export async function validateCatalogueImage(file, limit) {
    if (!['image/png','image/jpeg','image/webp'].includes(file.type) || file.size > limit) {
        throw new Error('Choose a JPEG, PNG or WebP up to ' + limit/1048576 + ' MiB.');
    }
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode().catch(() => { throw new Error('Unreadable image.'); });
        if (Math.max(image.naturalWidth,image.naturalHeight)>4096) throw new Error('Maximum 4096 pixels per side.');
    } finally {
        URL.revokeObjectURL(url);
    }
}
