/**
 * Reusable Admin UI — ID Card interaction helper.
 *
 * The Host application owns generation/API requests. This class only binds
 * the component actions, updates its own card, and provides a download fallback.
 */
export default class IdCard {
    constructor(options = {}) {
        const {
            root = document,
            onGenerate = null,
            onDownload = null,
        } = options;

        if (!root?.querySelectorAll) {
            throw new TypeError('IdCard requires a DOM root or document.');
        }

        if (onGenerate !== null && typeof onGenerate !== 'function') {
            throw new TypeError('IdCard onGenerate must be a function.');
        }

        if (onDownload !== null && typeof onDownload !== 'function') {
            throw new TypeError('IdCard onDownload must be a function.');
        }

        this.root = root;
        this.onGenerate = onGenerate;
        this.onDownload = onDownload;
        this.abortController = new AbortController();
        this.cards = new WeakSet();

        this.handleClick = this.handleClick.bind(this);
        this.root.addEventListener('click', this.handleClick, {
            signal: this.abortController.signal,
        });

        this.init();
    }

    init() {
        this.root.querySelectorAll('[data-rai-id-card]').forEach((card) => {
            this.cards.add(card);
        });

        return this;
    }

    async handleClick(event) {
        const target = event.target;

        if (!(target instanceof Element)) return;

        const button = target.closest('[data-rai-id-card-action]');
        if (!button) return;

        const card = button.closest('[data-rai-id-card]');
        if (!card || !this.root.contains(card)) return;

        const action = button.dataset.raiIdCardAction;

        if (action === 'generate') {
            if (!this.onGenerate || button.disabled) return;

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            const setImage = (imagePath, filename) => this.setImage(card, imagePath, filename);

            try {
                await this.onGenerate(card, setImage);
            } catch (error) {
                console.error('ID card generation failed:', error);
            } finally {
                // setImage replaces this button. Only restore it if it still exists.
                if (button.isConnected) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }
            }

            return;
        }

        if (action === 'download') {
            const imageUrl = button.dataset.imageUrl;
            const filename = button.dataset.filename || 'id-card';

            if (!imageUrl) return;

            if (this.onDownload) {
                await this.onDownload(imageUrl, filename, card);
                return;
            }

            await this.download(imageUrl, filename);
        }
    }

    /**
     * Update only the supplied card element.
     * imagePath may be a public path (/storage/...) or an absolute URL.
     */
    setImage(card, imagePath, filename = null) {
        if (!card?.matches?.('[data-rai-id-card]')) {
            throw new TypeError('setImage requires an ID card component element.');
        }

        if (!imagePath || typeof imagePath !== 'string') {
            throw new TypeError('setImage requires a valid image path or URL.');
        }

        const imageUrl = new URL(imagePath, document.baseURI).href;
        const preview = card.querySelector('.rai-id-card__preview');
        const actions = card.querySelector('.rai-id-card__actions');
        const status = card.querySelector('.rai-id-card__status');

        if (!preview || !actions) return false;

        const title = card.querySelector('.rai-id-card__title')?.textContent?.trim() || 'ID Card';
        const downloadName = filename || card.dataset.downloadFilename || 'id-card';
        const downloadLabel = card.dataset.downloadLabel || 'Download ID Card';

        const image = document.createElement('img');
        image.className = 'rai-id-card__image';
        image.src = imageUrl;
        image.alt = title + ' preview';
        image.loading = 'lazy';
        image.dataset.raiIdCardImage = '';

        const downloadButton = document.createElement('button');
        downloadButton.type = 'button';
        downloadButton.className = 'rai-id-card__button';
        downloadButton.dataset.raiIdCardAction = 'download';
        downloadButton.dataset.imageUrl = imageUrl;
        downloadButton.dataset.filename = downloadName;
        downloadButton.innerHTML = `
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M10 2.75v9m0 0 3.5-3.5M10 11.75l-3.5-3.5M3.5 13v3A1.5 1.5 0 0 0 5 17.5h10a1.5 1.5 0 0 0 1.5-1.5v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>${this.escapeHtml(downloadLabel)}</span>
        `;

        preview.replaceChildren(image);
        actions.replaceChildren(downloadButton);
        card.dataset.state = 'generated';

        if (status) {
            status.classList.remove('rai-id-card__status--empty');
            status.classList.add('rai-id-card__status--generated');
            status.textContent = 'Generated';
            const dot = document.createElement('span');
            dot.className = 'rai-id-card__status-dot';
            dot.setAttribute('aria-hidden', 'true');
            status.prepend(dot);
        }

        return true;
    }

    async download(imageUrl, filename = 'id-card') {
        const response = await fetch(imageUrl, { credentials: 'same-origin' });

        if (!response.ok) {
            throw new Error('Unable to download ID card image.');
        }

        const blob = await response.blob();
        const objectUrl = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href = objectUrl;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();

        URL.revokeObjectURL(objectUrl);
    }

    destroy() {
        this.abortController.abort();
    }
}

if (typeof window !== 'undefined') {
    window.AdminUiIdCard = IdCard;
}
