/* Pack Builder — lpb.js */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const root = document.getElementById('lpb-root');
        if (!root) return;

        // Debug: Log the raw data to console
        console.log('Raw packs data:', root.dataset.packs);
        
        let packs = [], products = [];
        try {
            packs = JSON.parse(root.dataset.packs || '[]');
            products = JSON.parse(root.dataset.products || '[]');
            
            // Debug: Log parsed data
            console.log('Parsed packs:', packs);
            console.log('Parsed products:', products);
        } catch (e) {
            console.error('Pack Builder: Error parsing data', e);
            root.innerHTML = '<p style="color:red; text-align:center; padding:40px;">Erreur de chargement des données. Veuillez rafraîchir la page.</p>';
            return;
        }

        const currency   = root.dataset.currency || '€';
        const btnText    = root.dataset.btn || 'Ajouter le pack au panier';
        const productId  = parseInt(root.dataset.productId, 10) || 0;

        // Ensure packs have all required properties
        packs = packs.map(pack => ({
            ...pack,
            image: pack.image || '', // Ensure image property exists
            price: parseFloat(pack.price) || 0,
            label: pack.label || `Pack ${pack.pairs} Paires`
        }));

        let activePack = packs[0] || null;
        let selections = [];
        let modalSlot = null;
        let searchQuery = '';

        function initSelections() {
            selections = Array(activePack ? activePack.pairs : 0).fill(null);
        }

        function render() {
            root.innerHTML = buildHTML();
            attachEvents();
        }

        function buildHTML() {
            if (!activePack) {
                return '<p>Aucun pack disponible.</p>';
            }
            return buildTabs() + buildProgress() + buildSlots() + buildInfo() + buildCTA();
        }

        function buildTabs() {
            return '<div class="lpb-pack-tabs">' +
                packs.map(pk => {
                    const isActive = pk === activePack ? ' active' : '';
                    
                    // If image exists, create image tab
                    if (pk.image && pk.image.trim() !== '') {
                        return '<div class="lpb-tab' + isActive + '" data-pairs="' + pk.pairs + '">' +
                            '<img class="lpb-tab-img" src="' + esc(pk.image) + '" alt="' + esc(pk.label) + '" loading="lazy" onerror="this.style.display=\'none\';this.parentElement.classList.add(\'lpb-tab-text-only\');">' +
                            '</div>';
                    } 
                    
                    // Otherwise create text tab
                    return '<div class="lpb-tab' + isActive + '" data-pairs="' + pk.pairs + '">' +
                        '<div class="lpb-tab-text">' +
                        '<div class="lpb-tab-pairs">' + pk.pairs + '</div>' +
                        '<div class="lpb-tab-label">Paires</div>' +
                        '<div class="lpb-tab-price">' + formatPrice(pk.price) + '</div>' +
                        '</div>' +
                        '</div>';
                }).join('') +
            '</div>';
        }

        function buildProgress() {
            const filled = selections.filter(Boolean).length;
            const total = activePack ? activePack.pairs : 0;
            const pct = total ? Math.round((filled / total) * 100) : 0;
            
            return '<div class="lpb-progress-wrap">' +
                '<div class="lpb-progress-label">' +
                '<span>Vos sélections</span>' +
                '<span>' + filled + ' / ' + total + '</span>' +
                '</div>' +
                '<div class="lpb-progress-bar">' +
                '<div class="lpb-progress-fill" style="width:' + pct + '%"></div>' +
                '</div>' +
                '</div>';
        }

        function buildSlots() {
            if (!activePack) return '';
            
            let html = '<div class="lpb-slots">';
            
            for (let i = 0; i < selections.length; i++) {
                const sel = selections[i];
                if (sel) {
                    html += '<div class="lpb-slot filled">' +
                        '<div class="lpb-slot-number">Paire ' + (i + 1) + '</div>' +
                        '<img class="lpb-slot-thumb" src="' + esc(sel.image) + '" alt="' + esc(sel.name) + '" loading="lazy">' +
                        '<div class="lpb-slot-name" title="' + esc(sel.name) + '">' + esc(sel.name) + '</div>' +
                        '<div class="lpb-slot-actions">' +
                        '<button class="lpb-btn-choose" data-slot="' + i + '">Changer</button>' +
                        '<button class="lpb-btn-clear" data-slot="' + i + '">✕</button>' +
                        '</div>' +
                        '</div>';
                } else {
                    html += '<div class="lpb-slot">' +
                        '<div class="lpb-slot-number">Paire ' + (i + 1) + '</div>' +
                        '<div class="lpb-slot-placeholder">Aucune lentille sélectionnée</div>' +
                        '<div class="lpb-slot-actions">' +
                        '<button class="lpb-btn-choose" data-slot="' + i + '">Choisir</button>' +
                        '</div>' +
                        '</div>';
                }
            }
            
            html += '</div>';
            return html;
        }

        function buildInfo() {
            if (!activePack) return '';
            
            return '<div class="lpb-info">' +
                '<span class="lpb-info-icon">ℹ️</span>' +
                '<span>Sélectionnez ' + activePack.pairs + ' paires de lentilles pour compléter votre <strong>' + esc(activePack.label) + '</strong> — ' + formatPrice(activePack.price) + '</span>' +
                '</div>';
        }

        function buildCTA() {
            const filled = selections.filter(Boolean).length;
            const total = activePack ? activePack.pairs : 0;
            const complete = filled === total && total > 0;
            
            let label;
            if (complete) {
                label = btnText + ' — ' + formatPrice(activePack.price);
            } else {
                const remaining = total - filled;
                label = 'Sélectionnez ' + remaining + ' lentille' + (remaining !== 1 ? 's' : '') + 
                        ' supplémentaire' + (remaining !== 1 ? 's' : '') + ' (' + filled + '/' + total + ')';
            }
            
            return '<button class="lpb-cta" id="lpb-cta"' + (complete ? '' : ' disabled') + '>' + label + '</button>';
        }

        function formatPrice(price) {
            return currency + parseFloat(price || 0).toFixed(2);
        }

        /* ---- Events ---- */
        function attachEvents() {
            // Pack tabs
            root.querySelectorAll('.lpb-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    const pairs = parseInt(tab.dataset.pairs, 10);
                    const newPack = packs.find(p => p.pairs === pairs);
                    if (newPack && newPack !== activePack) {
                        activePack = newPack;
                        initSelections();
                        render();
                    }
                });
            });

            // Choose lens
            root.querySelectorAll('.lpb-btn-choose').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    modalSlot = parseInt(btn.dataset.slot, 10);
                    openModal();
                });
            });

            // Clear slot
            root.querySelectorAll('.lpb-btn-clear').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const idx = parseInt(btn.dataset.slot, 10);
                    selections[idx] = null;
                    render();
                });
            });

            // CTA
            const cta = root.querySelector('#lpb-cta');
            if (cta) {
                cta.addEventListener('click', handleAddToCart);
            }
        }

        /* ---- Modal ---- */
        function openModal() {
            searchQuery = '';
            const overlay = document.createElement('div');
            overlay.className = 'lpb-modal-overlay';
            overlay.innerHTML = buildModal();
            document.body.appendChild(overlay);

            overlay.querySelector('.lpb-modal-close').addEventListener('click', closeModal);
            overlay.addEventListener('click', e => {
                if (e.target === overlay) closeModal();
            });

            const searchInput = overlay.querySelector('.lpb-modal-search input');
            searchInput.addEventListener('input', e => {
                searchQuery = e.target.value;
                updateModalList(overlay);
            });

            attachProductRowEvents(overlay);
            searchInput.focus();
        }

        function updateModalList(overlay) {
            const listEl = overlay.querySelector('.lpb-modal-list');
            if (listEl) {
                listEl.innerHTML = buildProductList();
                attachProductRowEvents(overlay);
            }
        }

        function closeModal() {
            const overlay = document.querySelector('.lpb-modal-overlay');
            if (overlay) overlay.remove();
        }

        function buildModal() {
            return '<div class="lpb-modal">' +
                '<div class="lpb-modal-head">' +
                '<h3>Choisir une lentille pour la paire ' + (modalSlot + 1) + '</h3>' +
                '<button class="lpb-modal-close">✕</button>' +
                '</div>' +
                '<div class="lpb-modal-search">' +
                '<input type="text" placeholder="Rechercher des lentilles…" value="' + esc(searchQuery) + '">' +
                '</div>' +
                '<div class="lpb-modal-list">' +
                buildProductList() +
                '</div>' +
                '</div>';
        }

        function buildProductList() {
            if (!products || products.length === 0) {
                return '<div class="lpb-empty-products">Aucun produit disponible.</div>';
            }

            const q = searchQuery.toLowerCase().trim();
            let filtered = products;
            
            if (q) {
                filtered = products.filter(p => 
                    (p.name && p.name.toLowerCase().includes(q)) || 
                    (p.sku && p.sku.toLowerCase().includes(q))
                );
            }

            if (filtered.length === 0) {
                return '<div class="lpb-empty-products">Aucune lentille trouvée.</div>';
            }

            let html = '';
            for (let i = 0; i < filtered.length; i++) {
                const p = filtered[i];
                html += '<div class="lpb-product-row" data-product-id="' + p.id + '">' +
                    '<img src="' + esc(p.image) + '" alt="' + esc(p.name) + '" loading="lazy">' +
                    '<div class="lpb-product-info">' +
                    '<div class="lpb-product-name">' + esc(p.name) + '</div>' +
                    (p.sku ? '<div class="lpb-product-sku">SKU: ' + esc(p.sku) + '</div>' : '') +
                    '</div>' +
                    '<div class="lpb-product-price">' + (p.price || '') + '</div>' +
                    '</div>';
            }
            
            return html;
        }

        function attachProductRowEvents(overlay) {
            overlay.querySelectorAll('.lpb-product-row').forEach(row => {
                row.addEventListener('click', () => {
                    const pid = parseInt(row.dataset.productId, 10);
                    const prod = products.find(p => p.id === pid);
                    if (prod && modalSlot !== null) {
                        selections[modalSlot] = prod;
                        closeModal();
                        render();
                    }
                });
            });
        }

        /* ---- Add to cart ---- */
        function handleAddToCart() {
            const filled = selections.filter(Boolean);
            if (filled.length !== activePack.pairs) return;

            const cta = root.querySelector('#lpb-cta');
            if (cta) {
                cta.disabled = true;
                cta.textContent = 'Ajout au panier…';
            }

            const body = new FormData();
            body.append('action', 'lpb_add_to_cart');
            body.append('nonce', root.dataset.nonce);
            body.append('pack_pairs', activePack.pairs);
            body.append('pack_label', activePack.label);
            body.append('pack_price', activePack.price);
            
            selections.forEach(s => body.append('selections[]', s.id));

            fetch(lpbAjax.url, { 
                method: 'POST', 
                body: body,
                credentials: 'same-origin'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('✓ Pack ajouté au panier !', 'success');
                    refreshWooCart();
                    
                    // Optional: Ask user if they want to view cart
                    setTimeout(() => {
                        if (confirm('Pack ajouté au panier ! Voir le panier maintenant ?')) {
                            window.location.href = data.data.cart_url;
                        }
                    }, 500);
                } else {
                    const msg = (data.data && data.data.message) ? data.data.message : 'Erreur lors de l\'ajout au panier.';
                    showToast(msg, 'error');
                }
            })
            .catch(err => {
                console.error('Add to cart error:', err);
                showToast('Erreur réseau. Veuillez réessayer.', 'error');
            })
            .finally(() => {
                if (cta) {
                    cta.disabled = false;
                    cta.textContent = btnText + ' — ' + formatPrice(activePack.price);
                }
            });
        }

        /* ---- Refresh WooCommerce cart fragments ---- */
        function refreshWooCart() {
            // Method 1: jQuery events (if jQuery is available)
            if (typeof jQuery !== 'undefined') {
                try {
                    jQuery(document.body).trigger('wc_fragment_refresh');
                    jQuery(document.body).trigger('added_to_cart', [{}, '', null]);
                } catch (e) {
                    console.warn('jQuery cart refresh error:', e);
                }
            }

            // Method 2: Manual fetch
            if (lpbAjax && lpbAjax.fragmentsUrl) {
                fetch(lpbAjax.fragmentsUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.fragments) return;
                    
                    Object.keys(data.fragments).forEach(selector => {
                        document.querySelectorAll(selector).forEach(el => {
                            const temp = document.createElement('div');
                            temp.innerHTML = data.fragments[selector];
                            if (temp.firstChild) {
                                el.replaceWith(temp.firstChild);
                            }
                        });
                    });
                })
                .catch(() => {});
            }
        }

        /* ---- Toast notification ---- */
        function showToast(msg, type = '') {
            let toast = document.getElementById('lpb-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'lpb-toast';
                toast.className = 'lpb-toast';
                document.body.appendChild(toast);
            }
            
            toast.className = 'lpb-toast ' + type;
            toast.textContent = msg;
            
            requestAnimationFrame(() => toast.classList.add('show'));
            
            clearTimeout(toast._hideTimeout);
            toast._hideTimeout = setTimeout(() => toast.classList.remove('show'), 3200);
        }

        /* ---- Escape HTML helper ---- */
        function esc(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        /* ---- Initialize ---- */
        initSelections();
        render();
    });
})();