import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'preview', 'label'];

    async compress(event) {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }

        if (this.hasLabelTarget) {
            this.labelTarget.textContent = 'Optimisation de la photo...';
        }

        try {
            const compressed = await this.resizeImage(file, 800);
            const dt = new DataTransfer();
            dt.items.add(compressed);
            this.inputTarget.files = dt.files;

            if (this.hasPreviewTarget) {
                this.previewTarget.src = URL.createObjectURL(compressed);
                this.previewTarget.classList.remove('hidden');
            }
            if (this.hasLabelTarget) {
                this.labelTarget.textContent = 'Modifier la photo';
            }
        } catch {
            if (this.hasLabelTarget) {
                this.labelTarget.textContent = 'Photo sélectionnée';
            }
        }
    }

    resizeImage(file, maxDimension) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    let { width, height } = img;
                    if (width > maxDimension || height > maxDimension) {
                        if (width >= height) {
                            height = Math.max(1, Math.round((height * maxDimension) / width));
                            width = maxDimension;
                        } else {
                            width = Math.max(1, Math.round((width * maxDimension) / height));
                            height = maxDimension;
                        }
                    }

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) {
                        reject(new Error('Canvas indisponible'));
                        return;
                    }
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob(
                        (blob) => {
                            if (!blob) {
                                reject(new Error('Conversion impossible'));
                                return;
                            }
                            const baseName = file.name.replace(/\.[^.]+$/, '') || 'plat';
                            resolve(new File([blob], `${baseName}.webp`, { type: 'image/webp' }));
                        },
                        'image/webp',
                        0.82
                    );
                };
                img.onerror = reject;
                img.src = String(reader.result);
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }
}
