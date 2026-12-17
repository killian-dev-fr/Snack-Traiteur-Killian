import { Controller } from '@hotwired/stimulus';

const STORAGE_KEY = 'snack_ti_payet_cart';
const MAX_BARQUETTES = 10;

export default class extends Controller {
    static targets = [
        'badge',
        'toast',
        'detailQty',
        'empty',
        'filled',
        'items',
        'total',
        'count',
        'formItems',
        'modal',
        'privacy',
    ];

    static values = {
        catalog: Object,
        ouvert: Boolean,
        clearOnConnect: Boolean,
        openModalOnLoad: Boolean,
        trashIcon: String,
    };

    connect() {
        if (this.clearOnConnectValue) {
            this.saveCart({});
        }

        this.detailQuantite = 1;
        this.cleanUnavailableItems();
        this.renderAll();

        if (this.openModalOnLoadValue && this.hasModalTarget && this.getTotalCount() > 0) {
            this.openModal();
        }
    }

    getCart() {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            if (!raw) {
                return {};
            }
            const parsed = JSON.parse(raw);
            if (typeof parsed !== 'object' || parsed === null || Array.isArray(parsed)) {
                return {};
            }
            return parsed;
        } catch {
            return {};
        }
    }

    saveCart(cart) {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(cart));
        } catch {
            // Ignore storage quota errors
        }
    }

    cleanUnavailableItems() {
        if (!this.hasCatalogValue || Object.keys(this.catalogValue).length === 0) {
            return;
        }

        const cart = this.getCart();
        let changed = false;

        for (const [id, qty] of Object.entries(cart)) {
            const plat = this.catalogValue[id];
            const numericQty = parseInt(qty, 10);
            if (!plat || !plat.commandable || Number.isNaN(numericQty) || numericQty <= 0) {
                delete cart[id];
                changed = true;
                continue;
            }
            if (plat.stockRestant !== null && numericQty > plat.stockRestant) {
                cart[id] = plat.stockRestant;
                changed = true;
            }
        }

        if (changed) {
            this.saveCart(cart);
        }
    }

    getTotalCount(cart = this.getCart()) {
        return Object.values(cart).reduce((sum, qty) => sum + (parseInt(qty, 10) || 0), 0);
    }

    add(event) {
        const platId = String(event.currentTarget.dataset.platId || '');
        const qtyToAdd = parseInt(event.currentTarget.dataset.quantite || '1', 10) || 1;
        this.addQuantity(platId, qtyToAdd);
    }

    incrementDetail() {
        const max = this.getDetailMax();
        if (this.detailQuantite < max) {
            this.detailQuantite += 1;
            this.updateDetailDisplay();
        } else {
            this.showToast(`Maximum ${max} barquette(s) disponible(s) pour cette commande.`);
        }
    }

    decrementDetail() {
        if (this.detailQuantite > 1) {
            this.detailQuantite -= 1;
            this.updateDetailDisplay();
        }
    }

    addDetail(event) {
        const platId = String(event.currentTarget.dataset.platId || '');
        if (this.addQuantity(platId, this.detailQuantite)) {
            this.detailQuantite = 1;
            this.updateDetailDisplay();
        }
    }

    getDetailMax() {
        if (!this.hasDetailQtyTarget) {
            return MAX_BARQUETTES;
        }
        const stock = this.detailQtyTarget.dataset.stock;
        const stockMax = stock !== undefined && stock !== '' ? parseInt(stock, 10) : MAX_BARQUETTES;
        return Math.max(1, Math.min(MAX_BARQUETTES, stockMax));
    }

    updateDetailDisplay() {
        if (this.hasDetailQtyTarget) {
            this.detailQtyTarget.textContent = String(this.detailQuantite);
        }
    }

    addQuantity(platId, qtyToAdd) {
        if (!this.ouvertValue) {
            this.showToast('Les commandes sont actuellement fermées.');
            return false;
        }

        const plat = this.catalogValue[platId];
        if (!plat || !plat.commandable) {
            this.showToast('Ce plat est épuisé.');
            return false;
        }

        const cart = this.getCart();
        const currentTotal = this.getTotalCount(cart);
        if (currentTotal + qtyToAdd > MAX_BARQUETTES) {
            this.showToast(`Une commande contient au plus ${MAX_BARQUETTES} barquettes.`);
            return false;
        }

        const currentPlatQty = parseInt(cart[platId] || 0, 10) || 0;
        const nextPlatQty = currentPlatQty + qtyToAdd;

        if (plat.stockRestant !== null && nextPlatQty > plat.stockRestant) {
            this.showToast(`Il ne reste que ${plat.stockRestant} portion(s) de « ${plat.nom} ».`);
            return false;
        }

        cart[platId] = nextPlatQty;
        this.saveCart(cart);
        this.renderAll();
        this.showToast(`« ${plat.nom} » ajouté au panier.`);
        return true;
    }

    incrementItem(event) {
        const platId = String(event.currentTarget.dataset.platId || '');
        this.addQuantity(platId, 1);
    }

    decrementItem(event) {
        const platId = String(event.currentTarget.dataset.platId || '');
        const cart = this.getCart();
        const current = parseInt(cart[platId] || 0, 10) || 0;

        if (current <= 1) {
            delete cart[platId];
        } else {
            cart[platId] = current - 1;
        }

        this.saveCart(cart);
        this.renderAll();
    }

    removeItem(event) {
        const platId = String(event.currentTarget.dataset.platId || '');
        const cart = this.getCart();
        delete cart[platId];
        this.saveCart(cart);
        this.renderAll();
    }

    clear() {
        this.saveCart({});
        this.renderAll();
    }

    openModal() {
        if (!this.ouvertValue) {
            this.showToast('Les commandes sont actuellement fermées.');
            return;
        }

        if (this.getTotalCount() === 0) {
            this.showToast('Votre panier est vide.');
            return;
        }

        if (this.hasModalTarget) {
            this.modalTarget.classList.remove('hidden');
            this.modalTarget.classList.add('flex');
        }
    }

    closeModal() {
        if (this.hasModalTarget) {
            this.modalTarget.classList.add('hidden');
            this.modalTarget.classList.remove('flex');
        }
    }

    togglePrivacy() {
        if (this.hasPrivacyTarget) {
            this.privacyTarget.classList.toggle('hidden');
        }
    }

    renderAll() {
        const cart = this.getCart();
        const totalCount = this.getTotalCount(cart);

        this.badgeTargets.forEach((badge) => {
            badge.textContent = String(totalCount);
            badge.classList.toggle('hidden', totalCount === 0);
        });

        if (this.hasEmptyTarget && this.hasFilledTarget && this.hasItemsTarget) {
            const entries = Object.entries(cart).filter(([id, qty]) => this.catalogValue[id] && qty > 0);
            if (entries.length === 0) {
                this.emptyTarget.classList.remove('hidden');
                this.filledTarget.classList.add('hidden');
            } else {
                this.emptyTarget.classList.add('hidden');
                this.filledTarget.classList.remove('hidden');
                this.renderCartItems(entries);
            }
        }
    }

    renderCartItems(entries) {
        let totalCents = 0;
        let totalCount = 0;
        const trashUrl = this.trashIconValue || '/images/icons/poubelle-light.svg';

        this.itemsTarget.innerHTML = '';
        if (this.hasFormItemsTarget) {
            this.formItemsTarget.innerHTML = '';
        }

        for (const [id, rawQty] of entries) {
            const plat = this.catalogValue[id];
            const qty = parseInt(rawQty, 10);
            const lineCents = plat.prixCents * qty;
            totalCents += lineCents;
            totalCount += qty;

            const card = document.createElement('article');
            card.className = 'bg-white rounded-xl shadow-sm border border-[#3D2C2E]/10 overflow-hidden';

            const imgSrc = plat.photo ? `/uploads/plats/${this.escapeHtml(plat.photo)}` : '';
            const photoBlock = imgSrc
                ? `<img src="${imgSrc}" alt="${this.escapeHtml(plat.nom)}" class="w-full h-36 object-cover">`
                : `<div class="w-full h-36 bg-[#E9C46A]/30 flex items-center justify-center text-[#3D2C2E] font-semibold">Photo du plat</div>`;

            card.innerHTML = `
                <div class="relative">
                    ${photoBlock}
                    <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/15 to-transparent"></div>
                    <h2 class="absolute bottom-3 left-4 right-14 text-white font-bold text-xl leading-tight drop-shadow">${this.escapeHtml(plat.nom)}</h2>
                    <button type="button"
                        data-action="click->cart#removeItem"
                        data-plat-id="${this.escapeHtml(id)}"
                        aria-label="Retirer ${this.escapeHtml(plat.nom)} du panier"
                        class="absolute top-3 right-3 min-h-[48px] min-w-[48px] rounded-full bg-[#3D2C2E]/75 hover:bg-[#3D2C2E] flex items-center justify-center cursor-pointer transition">
                        <img src="${this.escapeHtml(trashUrl)}" alt="" width="24" height="24" class="w-6 h-6">
                    </button>
                </div>
                <div class="p-4 space-y-3">
                    <div>
                        <span class="inline-block bg-[#E9C46A] text-[#3D2C2E] font-medium text-sm px-3 py-1 rounded-full">
                            ${this.escapeHtml(plat.allergenesAffichage)}
                        </span>
                    </div>
                    ${plat.description ? `<p class="text-[#3D2C2E] text-base leading-snug">${this.escapeHtml(plat.description)}</p>` : ''}
                    <div class="flex items-center justify-between pt-2">
                        <span class="text-[#3D2C2E] font-bold text-xl">${this.formatEuros(lineCents)}</span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                data-action="click->cart#decrementItem"
                                data-plat-id="${this.escapeHtml(id)}"
                                aria-label="Diminuer la quantité de ${this.escapeHtml(plat.nom)}"
                                class="min-h-[48px] min-w-[48px] rounded-full bg-[#E9C46A] hover:bg-[#dfb552] text-[#3D2C2E] font-extrabold text-2xl flex items-center justify-center cursor-pointer transition">
                                −
                            </button>
                            <span class="min-w-[36px] text-center font-bold text-lg text-[#3D2C2E]">${qty}</span>
                            <button type="button"
                                data-action="click->cart#incrementItem"
                                data-plat-id="${this.escapeHtml(id)}"
                                aria-label="Augmenter la quantité de ${this.escapeHtml(plat.nom)}"
                                class="min-h-[48px] min-w-[48px] rounded-full bg-[#E9C46A] hover:bg-[#dfb552] text-[#3D2C2E] font-extrabold text-2xl flex items-center justify-center cursor-pointer transition">
                                +
                            </button>
                        </div>
                    </div>
                </div>
            `;

            this.itemsTarget.appendChild(card);

            if (this.hasFormItemsTarget) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${id}]`;
                input.value = String(qty);
                this.formItemsTarget.appendChild(input);
            }
        }

        if (this.hasTotalTarget) {
            this.totalTarget.textContent = this.formatEuros(totalCents);
        }

        if (this.hasCountTarget) {
            this.countTarget.textContent = `${totalCount} ${totalCount > 1 ? 'articles' : 'article'}`;
        }
    }

    formatEuros(cents) {
        return (cents / 100).toFixed(2).replace('.', ',') + ' €';
    }

    escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    showToast(message) {
        if (!this.hasToastTarget) {
            return;
        }
        this.toastTarget.textContent = message;
        this.toastTarget.classList.remove('hidden');
        clearTimeout(this.toastTimeout);
        this.toastTimeout = setTimeout(() => {
            this.toastTarget.classList.add('hidden');
        }, 3500);
    }
}
