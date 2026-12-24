<?php

namespace App\Services;

use App\Support\CsvCell;
use Illuminate\Database\Eloquent\Builder as ModelQuery;
use Illuminate\Database\Query\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XMLWriter;
use ZipArchive;

class MarketplaceExport
{
    /** @param list<string> $columns */
    public function download(Builder|ModelQuery $query, array $columns, string $name, string $format, ?callable $project = null, ?FinancialTotals $totals = null): StreamedResponse
    {
        return $this->stream($this->rows($this->records($query, $project), $columns, $totals), $name, $format);
    }

    /** @param iterable<list<mixed>> $rows */
    public function stream(iterable $rows, string $name, string $format): StreamedResponse
    {
        $excel = $format === 'xlsx';
        abort_if($excel && (! class_exists(ZipArchive::class) || ! class_exists(XMLWriter::class)), 503, 'Workbook support is unavailable.');
        $mime = $excel ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';

        return response()->streamDownload(function () use ($rows, $excel): void {
            if ($excel) {
                $this->workbook($rows);

                return;
            }
            $out = fopen('php://output', 'wb');
            foreach ($rows as $row) {
                fputcsv($out, array_map(CsvCell::format(...), $row), ',', '"', '');
            }
            fclose($out);
        }, $name.'-'.now()->format('Ymd-His').'.'.$format, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store']);
    }

    /** @param iterable<object> $records
     * @param  list<string>  $columns
     * @return \Generator<int,list<mixed>>
     */
    public function rows(iterable $records, array $columns, ?FinancialTotals $totals = null): \Generator
    {
        yield $columns;
        foreach ($records as $row) {
            $totals?->add($row);
            yield array_map(fn (string $field): mixed => $row->$field, $columns);
        }
        if ($totals) {
            yield from $totals->footers($columns);
        }
    }

    /** @return \Generator<int,object> */
    public function records(Builder|ModelQuery $query, ?callable $project): \Generator
    {
        $rows = $query->lazyByIdDesc($project ? 100 : 500);
        if ($project instanceof InvoiceTaxReport) {
            $rows = $rows->chunk(100)->flatMap(function ($batch) use ($project) {
                $records = $batch->collect();
                $project->prepare($records);

                return $records->map($project);
            });
            $project = null;
        }
        foreach ($rows as $row) {
            if ($project !== null) {
                $row = $project($row);
            }
            yield $row;
        }
    }

    /** @param iterable<list<mixed>> $rows */
    private function workbook(iterable $rows): void
    {
        $files = [];
        try {
            $path = $files[] = tempnam(sys_get_temp_dir(), 'market-');
            $zip = new ZipArchive;
            throw_unless($path && $zip->open($path, ZipArchive::OVERWRITE) === true, \RuntimeException::class, 'Workbook storage unavailable.');
            $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $sheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $relations = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $types = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $book = '<workbook xmlns="'.$sheet.'" xmlns:r="'.$office.'"><sheets>';
            $zip->addFromString('_rels/.rels', $relations.'<Relationship Id="rId1" Type="'.$office.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $number = 0;
            $count = 0;
            foreach ($rows as $row) {
                if (! $count || $count === 1048576) {
                    if ($count) {
                        $this->finishSheet($xml);
                        unset($xml);
                        $zip->addFile($file, 'xl/'.$part);
                    } else {
                        $header = $row;
                    }
                    $number++;
                    $part = 'worksheets/sheet'.$number.'.xml';
                    $file = $files[] = tempnam(sys_get_temp_dir(), 'sheet-');
                    $xml = new XMLWriter;
                    throw_unless($file && $xml->openUri($file), \RuntimeException::class, 'Worksheet storage unavailable.');
                    $xml->startElementNS(null, 'worksheet', $sheet);
                    $xml->startElement('sheetData');
                    $types .= '<Override PartName="/xl/'.$part.'" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                    $book .= '<sheet name="Records '.$number.'" sheetId="'.$number.'" r:id="rId'.$number.'"/>';
                    $relations .= '<Relationship Id="rId'.$number.'" Type="'.$office.'/worksheet" Target="'.$part.'"/>';
                    $this->writeRow($xml, $header);
                    $count = 1;
                    if ($number === 1) {
                        continue;
                    }
                }
                $this->writeRow($xml, $row);
                $count++;
            }
            $this->finishSheet($xml);
            unset($xml);
            $zip->addFile($file, 'xl/'.$part);
            $zip->addFromString('xl/workbook.xml', $book.'</sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $relations.'</Relationships>');
            $zip->addFromString('[Content_Types].xml', $types.'</Types>');
            throw_unless($zip->close(), \RuntimeException::class, 'Workbook creation failed.');
            readfile($path);
        } finally {
            unset($xml,$zip);
            foreach ($files as $file) {
                if ($file && is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    /** @param list<mixed> $row */
    private function writeRow(XMLWriter $xml, array $row): void
    {
        $xml->startElement('row');
        foreach ($row as $value) {
            $xml->startElement('c');
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', '', (string) $value);
            if (trim($text) !== $text) {
                $xml->writeAttribute('xml:space', 'preserve');
            }
            $xml->text($text);
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function finishSheet(XMLWriter $xml): void
    {
        $xml->endElement();
        $xml->endElement();
        $xml->flush();
    }
}
