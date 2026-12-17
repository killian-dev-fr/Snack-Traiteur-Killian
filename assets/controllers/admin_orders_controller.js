import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['soundToggle', 'soundStatus', 'ordersList', 'totauxList'];
    static values = {
        checkUrl: String,
        audioUrl: String,
        knownIds: Array,
        intervalMs: { type: Number, default: 10000 },
    };

    connect() {
        this.soundEnabled = true;
        this.knownSet = new Set((this.knownIdsValue || []).map((id) => Number(id)));
        this.audio = new Audio(this.audioUrlValue || '/audio/notification.wav');
        this.audio.preload = 'auto';
        this.timer = setInterval(() => this.poll(), this.intervalMsValue);
    }

    disconnect() {
        if (this.timer) {
            clearInterval(this.timer);
        }
    }

    toggleSound() {
        this.soundEnabled = !this.soundEnabled;
        if (this.soundEnabled) {
            this.audio.play().catch(() => {});
        }
        if (this.hasSoundStatusTarget) {
            this.soundStatusTarget.textContent = this.soundEnabled
                ? 'Alerte sonore active'
                : 'Alerte sonore coupée';
        }
    }

    async poll() {
        try {
            const response = await fetch(this.checkUrlValue, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                return;
            }
            const data = await response.json();
            const incomingIds = Array.isArray(data.pendingIds) ? data.pendingIds.map(Number) : [];

            let hasNewOrder = false;
            for (const id of incomingIds) {
                if (!this.knownSet.has(id)) {
                    hasNewOrder = true;
                    break;
                }
            }

            if (hasNewOrder && this.soundEnabled) {
                this.audio.currentTime = 0;
                this.audio.play().catch(() => {});
            }

            const changed =
                hasNewOrder ||
                incomingIds.length !== this.knownSet.size ||
                incomingIds.some((id) => !this.knownSet.has(id));

            this.knownSet = new Set(incomingIds);

            if (changed && typeof data.ordersHtml === 'string' && this.hasOrdersListTarget) {
                this.ordersListTarget.innerHTML = data.ordersHtml;
            }

            if (changed && typeof data.totauxHtml === 'string' && this.hasTotauxListTarget) {
                this.totauxListTarget.innerHTML = data.totauxHtml;
            }
        } catch {
            // Silent retry on next polling cycle
        }
    }
}
