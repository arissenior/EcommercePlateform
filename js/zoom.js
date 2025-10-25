// zoom.js - Système de zoom avancé pour les images produits

class ImageZoom {
    constructor(options = {}) {
        this.defaultOptions = {
            zoomFactor: 2,
            maxZoom: 4,
            minZoom: 1,
            scrollStep: 0.1,
            lensSize: 200,
            lensBorder: '2px solid #fff',
            lensShadow: '0 0 10px rgba(0,0,0,0.3)',
            zoomContainer: null,
            enableWheel: true,
            enableClick: true,
            enableHover: false,
            enableTouch: true
        };
        
        this.options = { ...this.defaultOptions, ...options };
        this.isActive = false;
        this.currentZoom = 1;
        this.isFullscreen = false;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.createZoomLens();
        this.createZoomContainer();
        this.setupFullscreen();
    }

    setupEventListeners() {
        // Événements souris
        if (this.options.enableHover) {
            this.image.addEventListener('mouseenter', () => this.activateZoom());
            this.image.addEventListener('mouseleave', () => this.deactivateZoom());
            this.image.addEventListener('mousemove', (e) => this.onMouseMove(e));
        }

        if (this.options.enableClick) {
            this.image.addEventListener('click', (e) => this.toggleZoomMode(e));
        }

        // Zoom molette
        if (this.options.enableWheel) {
            this.image.addEventListener('wheel', (e) => this.onWheelZoom(e));
        }

        // Touch events
        if (this.options.enableTouch) {
            this.image.addEventListener('touchstart', (e) => this.onTouchStart(e));
            this.image.addEventListener('touchmove', (e) => this.onTouchMove(e));
            this.image.addEventListener('touchend', () => this.onTouchEnd());
        }

        // Clavier
        document.addEventListener('keydown', (e) => this.onKeyDown(e));
    }

    createZoomLens() {
        this.lens = document.createElement('div');
        this.lens.className = 'zoom-lens';
        Object.assign(this.lens.style, {
            position: 'absolute',
            width: `${this.options.lensSize}px`,
            height: `${this.options.lensSize}px`,
            border: this.options.lensBorder,
            borderRadius: '50%',
            boxShadow: this.options.lensShadow,
            cursor: 'none',
            pointerEvents: 'none',
            opacity: '0',
            transition: 'opacity 0.2s ease',
            zIndex: '1000'
        });

        this.image.parentElement.style.position = 'relative';
        this.image.parentElement.appendChild(this.lens);
    }

    createZoomContainer() {
        if (!this.options.zoomContainer) {
            this.zoomContainer = document.createElement('div');
            this.zoomContainer.className = 'zoom-container';
            Object.assign(this.zoomContainer.style, {
                position: 'fixed',
                top: '50%',
                left: '50%',
                transform: 'translate(-50%, -50%)',
                width: '80vw',
                height: '80vh',
                backgroundColor: 'white',
                borderRadius: '12px',
                boxShadow: '0 20px 60px rgba(0,0,0,0.3)',
                zIndex: '10000',
                opacity: '0',
                visibility: 'hidden',
                transition: 'all 0.3s ease',
                overflow: 'hidden'
            });

            this.zoomImage = this.image.cloneNode();
            Object.assign(this.zoomImage.style, {
                width: '100%',
                height: '100%',
                objectFit: 'contain',
                cursor: 'zoom-out'
            });

            this.zoomContainer.appendChild(this.zoomImage);
            document.body.appendChild(this.zoomContainer);

            // Bouton de fermeture
            this.closeButton = document.createElement('button');
            this.closeButton.className = 'zoom-close';
            this.closeButton.innerHTML = '&times;';
            Object.assign(this.closeButton.style, {
                position: 'absolute',
                top: '15px',
                right: '15px',
                width: '40px',
                height: '40px',
                borderRadius: '50%',
                border: 'none',
                backgroundColor: 'white',
                boxShadow: '0 2px 10px rgba(0,0,0,0.2)',
                fontSize: '20px',
                cursor: 'pointer',
                zIndex: '10001'
            });

            this.closeButton.addEventListener('click', () => this.closeZoom());
            this.zoomContainer.appendChild(this.closeButton);

            // Contrôles de zoom
            this.createZoomControls();
        } else {
            this.zoomContainer = this.options.zoomContainer;
        }
    }

    createZoomControls() {
        const controls = document.createElement('div');
        controls.className = 'zoom-controls';
        Object.assign(controls.style, {
            position: 'absolute',
            bottom: '20px',
            left: '50%',
            transform: 'translateX(-50%)',
            display: 'flex',
            gap: '10px',
            backgroundColor: 'white',
            padding: '10px',
            borderRadius: '25px',
            boxShadow: '0 4px 15px rgba(0,0,0,0.15)',
            zIndex: '10001'
        });

        // Bouton zoom -
        this.zoomOutBtn = this.createControlButton('-', 'zoom-out', () => this.zoomOut());
        // Bouton reset
        this.resetBtn = this.createControlButton('⟲', 'reset', () => this.resetZoom());
        // Bouton zoom +
        this.zoomInBtn = this.createControlButton('+', 'zoom-in', () => this.zoomIn());
        // Bouton plein écran
        this.fullscreenBtn = this.createControlButton('⛶', 'fullscreen', () => this.toggleFullscreen());

        controls.appendChild(this.zoomOutBtn);
        controls.appendChild(this.resetBtn);
        controls.appendChild(this.zoomInBtn);
        controls.appendChild(this.fullscreenBtn);

        this.zoomContainer.appendChild(controls);
    }

    createControlButton(text, className, onClick) {
        const button = document.createElement('button');
        button.className = `zoom-control ${className}`;
        button.textContent = text;
        Object.assign(button.style, {
            width: '40px',
            height: '40px',
            borderRadius: '50%',
            border: 'none',
            backgroundColor: '#f8f9fa',
            fontSize: '16px',
            cursor: 'pointer',
            transition: 'all 0.2s ease'
        });

        button.addEventListener('mouseenter', () => {
            button.style.backgroundColor = '#e9ecef';
        });

        button.addEventListener('mouseleave', () => {
            button.style.backgroundColor = '#f8f9fa';
        });

        button.addEventListener('click', onClick);

        return button;
    }

    setupFullscreen() {
        document.addEventListener('fullscreenchange', () => {
            this.isFullscreen = !!document.fullscreenElement;
            this.adjustZoomForFullscreen();
        });
    }

    activateZoom() {
        if (!this.isActive) {
            this.isActive = true;
            this.lens.style.opacity = '1';
        }
    }

    deactivateZoom() {
        if (this.isActive && !this.zoomContainer.style.visibility === 'visible') {
            this.isActive = false;
            this.lens.style.opacity = '0';
        }
    }

    onMouseMove(e) {
        if (!this.isActive) return;

        const rect = this.image.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        // Positionner la loupe
        const lensX = x - this.options.lensSize / 2;
        const lensY = y - this.options.lensSize / 2;

        // Garder la loupe dans les limites
        const maxX = rect.width - this.options.lensSize;
        const maxY = rect.height - this.options.lensSize;

        this.lens.style.left = `${Math.max(0, Math.min(lensX, maxX))}px`;
        this.lens.style.top = `${Math.max(0, Math.min(lensY, maxY))}px`;

        // Calculer la position de zoom
        if (this.zoomImage) {
            const zoomX = (x / rect.width) * 100;
            const zoomY = (y / rect.height) * 100;

            this.zoomImage.style.transformOrigin = `${zoomX}% ${zoomY}%`;
            this.zoomImage.style.transform = `scale(${this.options.zoomFactor})`;
        }
    }

    onWheelZoom(e) {
        e.preventDefault();
        
        const delta = e.deltaY > 0 ? -this.options.scrollStep : this.options.scrollStep;
        this.currentZoom = Math.max(
            this.options.minZoom,
            Math.min(this.options.maxZoom, this.currentZoom + delta)
        );

        this.applyZoom();
    }

    onTouchStart(e) {
        if (e.touches.length === 2) {
            this.touchStartDistance = this.getTouchDistance(e.touches);
            this.touchStartZoom = this.currentZoom;
        }
    }

    onTouchMove(e) {
        if (e.touches.length === 2) {
            e.preventDefault();
            
            const currentDistance = this.getTouchDistance(e.touches);
            const scale = currentDistance / this.touchStartDistance;
            
            this.currentZoom = Math.max(
                this.options.minZoom,
                Math.min(this.options.maxZoom, this.touchStartZoom * scale)
            );

            this.applyZoom();
        }
    }

    onTouchEnd() {
        this.touchStartDistance = null;
        this.touchStartZoom = null;
    }

    getTouchDistance(touches) {
        const dx = touches[0].clientX - touches[1].clientX;
        const dy = touches[0].clientY - touches[1].clientY;
        return Math.sqrt(dx * dx + dy * dy);
    }

    onKeyDown(e) {
        if (this.zoomContainer.style.visibility === 'visible') {
            switch(e.key) {
                case 'Escape':
                    this.closeZoom();
                    break;
                case '+':
                case '=':
                    e.preventDefault();
                    this.zoomIn();
                    break;
                case '-':
                    e.preventDefault();
                    this.zoomOut();
                    break;
                case '0':
                    e.preventDefault();
                    this.resetZoom();
                    break;
                case 'f':
                case 'F':
                    e.preventDefault();
                    this.toggleFullscreen();
                    break;
            }
        }
    }

    toggleZoomMode(e) {
        if (this.zoomContainer.style.visibility === 'visible') {
            this.closeZoom();
        } else {
            this.openZoom(e);
        }
    }

    openZoom(e) {
        this.zoomImage.src = this.image.src;
        this.zoomContainer.style.opacity = '1';
        this.zoomContainer.style.visibility = 'visible';

        // Position initiale basée sur le clic
        if (e) {
            const rect = this.image.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width * 100;
            const y = (e.clientY - rect.top) / rect.height * 100;
            
            this.zoomImage.style.transformOrigin = `${x}% ${y}%`;
        }

        this.currentZoom = this.options.zoomFactor;
        this.applyZoom();
        this.updateControls();

        // Animation d'entrée
        this.zoomContainer.style.transform = 'translate(-50%, -50%) scale(0.9)';
        setTimeout(() => {
            this.zoomContainer.style.transform = 'translate(-50%, -50%) scale(1)';
        }, 10);
    }

    closeZoom() {
        this.zoomContainer.style.opacity = '0';
        this.zoomContainer.style.visibility = 'hidden';
        this.currentZoom = 1;
        
        if (this.isFullscreen) {
            this.exitFullscreen();
        }
    }

    zoomIn() {
        this.currentZoom = Math.min(this.options.maxZoom, this.currentZoom + this.options.scrollStep);
        this.applyZoom();
        this.updateControls();
    }

    zoomOut() {
        this.currentZoom = Math.max(this.options.minZoom, this.currentZoom - this.options.scrollStep);
        this.applyZoom();
        this.updateControls();
    }

    resetZoom() {
        this.currentZoom = this.options.zoomFactor;
        this.applyZoom();
        this.updateControls();
    }

    applyZoom() {
        if (this.zoomImage) {
            this.zoomImage.style.transform = `scale(${this.currentZoom})`;
        }
    }

    updateControls() {
        // Mettre à jour l'état des boutons
        if (this.zoomOutBtn) {
            this.zoomOutBtn.disabled = this.currentZoom <= this.options.minZoom;
        }
        
        if (this.zoomInBtn) {
            this.zoomInBtn.disabled = this.currentZoom >= this.options.maxZoom;
        }

        // Mettre à jour l'indicateur de zoom
        this.updateZoomIndicator();
    }

    updateZoomIndicator() {
        let indicator = this.zoomContainer.querySelector('.zoom-level');
        
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.className = 'zoom-level';
            Object.assign(indicator.style, {
                position: 'absolute',
                top: '20px',
                left: '20px',
                backgroundColor: 'rgba(0,0,0,0.7)',
                color: 'white',
                padding: '5px 10px',
                borderRadius: '15px',
                fontSize: '14px',
                zIndex: '10001'
            });
            this.zoomContainer.appendChild(indicator);
        }

        indicator.textContent = `${Math.round(this.currentZoom * 100)}%`;
    }

    toggleFullscreen() {
        if (!this.isFullscreen) {
            this.enterFullscreen();
        } else {
            this.exitFullscreen();
        }
    }

    enterFullscreen() {
        if (this.zoomContainer.requestFullscreen) {
            this.zoomContainer.requestFullscreen();
        } else if (this.zoomContainer.webkitRequestFullscreen) {
            this.zoomContainer.webkitRequestFullscreen();
        } else if (this.zoomContainer.msRequestFullscreen) {
            this.zoomContainer.msRequestFullscreen();
        }
    }

    exitFullscreen() {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }

    adjustZoomForFullscreen() {
        if (this.isFullscreen) {
            this.zoomContainer.style.width = '100vw';
            this.zoomContainer.style.height = '100vh';
            this.zoomContainer.style.borderRadius = '0';
        } else {
            this.zoomContainer.style.width = '80vw';
            this.zoomContainer.style.height = '80vh';
            this.zoomContainer.style.borderRadius = '12px';
        }
    }

    // Méthodes utilitaires
    destroy() {
        // Nettoyage des événements et éléments DOM
        if (this.lens && this.lens.parentNode) {
            this.lens.parentNode.removeChild(this.lens);
        }
        
        if (this.zoomContainer && this.zoomContainer.parentNode) {
            this.zoomContainer.parentNode.removeChild(this.zoomContainer);
        }
    }

    updateImage(newImage) {
        this.image = newImage;
        this.deactivateZoom();
        this.setupEventListeners();
    }
}

// Factory function pour une utilisation simplifiée
function createImageZoom(imageElement, options = {}) {
    if (!imageElement) {
        console.error('Image element is required for zoom functionality');
        return null;
    }

    options.image = imageElement;
    return new ImageZoom(options);
}

// Auto-initialisation pour les images avec data-zoom
document.addEventListener('DOMContentLoaded', function() {
    const zoomableImages = document.querySelectorAll('[data-zoom="true"]');
    
    zoomableImages.forEach(image => {
        createImageZoom(image, {
            zoomFactor: parseFloat(image.dataset.zoomFactor) || 2,
            maxZoom: parseFloat(image.dataset.maxZoom) || 4,
            enableHover: image.dataset.zoomHover !== 'false',
            enableClick: image.dataset.zoomClick !== 'false'
        });
    });
});

// Styles CSS pour le système de zoom
const zoomStyles = `
.zoom-lens {
    position: absolute;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.2s ease;
    border-radius: 50%;
    box-shadow: 0 0 20px rgba(0,0,0,0.3);
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(2px);
    z-index: 1000;
}

.zoom-container {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    z-index: 10000;
    overflow: hidden;
    transition: all 0.3s ease;
}

.zoom-container img {
    transition: transform 0.3s ease;
    cursor: move;
}

.zoom-close {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 50%;
    background: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    font-size: 20px;
    cursor: pointer;
    z-index: 10001;
    transition: all 0.2s ease;
}

.zoom-close:hover {
    background: #f8f9fa;
    transform: scale(1.1);
}

.zoom-controls {
    position: absolute;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 10px;
    background: white;
    padding: 10px;
    border-radius: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    z-index: 10001;
}

.zoom-control {
    width: 40px;
    height: 40px;
    border: none;
    border-radius: 50%;
    background: #f8f9fa;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.zoom-control:hover:not(:disabled) {
    background: #e9ecef;
    transform: scale(1.1);
}

.zoom-control:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.zoom-level {
    position: absolute;
    top: 20px;
    left: 20px;
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 14px;
    z-index: 10001;
}

/* Animation pour le conteneur de zoom */
@keyframes zoomIn {
    from {
        opacity: 0;
        transform: translate(-50%, -50%) scale(0.8);
    }
    to {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1);
    }
}

@keyframes zoomOut {
    from {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1);
    }
    to {
        opacity: 0;
        transform: translate(-50%, -50%) scale(0.8);
    }
}

.zoom-container.zooming-in {
    animation: zoomIn 0.3s ease;
}

.zoom-container.zooming-out {
    animation: zoomOut 0.3s ease;
}

/* Styles pour le mode plein écran */
.zoom-container:fullscreen {
    width: 100vw !important;
    height: 100vh !important;
    border-radius: 0 !important;
}

.zoom-container:-webkit-full-screen {
    width: 100vw !important;
    height: 100vh !important;
    border-radius: 0 !important;
}

.zoom-container:-moz-full-screen {
    width: 100vw !important;
    height: 100vh !important;
    border-radius: 0 !important;
}

.zoom-container:-ms-fullscreen {
    width: 100vw !important;
    height: 100vh !important;
    border-radius: 0 !important;
}

/* Indicateur de chargement */
.zoom-loading {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 40px;
    height: 40px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    z-index: 10002;
}

@keyframes spin {
    0% { transform: translate(-50%, -50%) rotate(0deg); }
    100% { transform: translate(-50%, -50%) rotate(360deg); }
}
`;

// Injection des styles
const styleSheet = document.createElement('style');
styleSheet.textContent = zoomStyles;
document.head.appendChild(styleSheet);

// Export pour utilisation modular
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { ImageZoom, createImageZoom };
}