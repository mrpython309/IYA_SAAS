(function () {
    var REFERENCE_WIDTH = 780;
    var ANIMATIONS = {
        'fade-in': 'anim-fade-in',
        'fade-out': 'anim-fade-out',
        'slide-left': 'anim-slide-left',
        'slide-right': 'anim-slide-right',
        'zoom-in': 'anim-zoom-in',
        'zoom-out': 'anim-zoom-out',
        'bounce': 'anim-bounce'
    };

    function stageAspectNumber(aspectRatio) {
        if (aspectRatio === '9:16') return 9 / 16;
        if (aspectRatio === '4:3') return 4 / 3;
        if (aspectRatio === '1:1') return 1;
        return 16 / 9;
    }

    function rotationLayoutScale(rotationDeg, aspect, fitMode) {
        var rad = ((Number(rotationDeg) || 0) * Math.PI) / 180;
        var cos = Math.abs(Math.cos(rad));
        var sin = Math.abs(Math.sin(rad));
        var a = aspect > 0 ? aspect : (16 / 9);
        var spanW = (a * cos) + sin;
        var spanH = (a * sin) + cos;
        if (!(spanW > 0) || !(spanH > 0)) return 1;
        var contain = Math.min(a / spanW, 1 / spanH);
        var cover = Math.max(a / spanW, 1 / spanH);
        var scale = fitMode === 'cover' ? cover : contain;
        if (!isFinite(scale) || scale <= 0) return 1;
        return scale;
    }

    function imageAdjustTransform(adj, aspect, fitMode) {
        adj = adj || {};
        var scaleX = adj.flipH ? -1 : 1;
        var scaleY = adj.flipV ? -1 : 1;
        var zoomScale = (Number(adj.zoom) || 100) / 100;
        var fitScale = rotationLayoutScale(adj.rotation || 0, aspect, fitMode);
        return 'rotate(' + (adj.rotation || 0) + 'deg) scale(' + (scaleX * zoomScale * fitScale) + ', ' + (scaleY * zoomScale * fitScale) + ')';
    }

    function mediaFilterCss(adj, blurScale) {
        adj = adj || {};
        var b = adj.brightness !== undefined ? adj.brightness : 100;
        var c = adj.contrast !== undefined ? adj.contrast : 100;
        var s = adj.saturation !== undefined ? adj.saturation : 100;
        var bl = (Number(adj.blur) || 0) * (blurScale || 1);
        var o = adj.opacity !== undefined ? adj.opacity : 100;
        return 'brightness(' + b + '%) contrast(' + c + '%) saturate(' + s + '%) blur(' + bl + 'px) opacity(' + o + '%)';
    }

    function directChild(host, className) {
        if (!host) return null;
        var children = host.children || [];
        for (var i = 0; i < children.length; i++) {
            if (children[i].classList && children[i].classList.contains(className)) {
                return children[i];
            }
        }
        return null;
    }

    function ensureOverlay(host) {
        var overlay = directChild(host, 'studio-overlays');
        if (overlay) return overlay;
        overlay = document.createElement('div');
        overlay.className = 'studio-overlays';
        var layout = host.querySelector ? host.querySelector('#layout-board') : null;
        if (layout && layout.parentNode === host) {
            host.insertBefore(overlay, layout);
        } else {
            host.appendChild(overlay);
        }
        return overlay;
    }

    function textLayer(layer) {
        var el = document.createElement('div');
        el.className = 'studio-text';
        el.textContent = layer.text || '';
        el.style.fontSize = (layer.fontSize || 22) + 'px';
        el.style.color = layer.color || '#ffffff';
        el.style.background = layer.bgColor || 'rgba(15, 23, 42, 0.85)';
        el.style.fontFamily = layer.fontFamily || 'Inter, sans-serif';
        el.style.fontWeight = layer.fontWeight || '700';
        el.style.fontStyle = layer.fontStyle || 'normal';
        el.style.textDecoration = layer.textDecoration || 'none';
        el.style.textTransform = layer.textTransform || 'none';
        el.style.letterSpacing = layer.letterSpacing || 'normal';
        el.style.textAlign = layer.textAlign || 'center';
        el.style.padding = layer.padding || '6px 14px';
        el.style.borderRadius = layer.borderRadius || '8px';
        el.style.whiteSpace = 'pre-wrap';
        el.style.lineHeight = '1.25';
        if (layer.border) el.style.border = layer.border;
        el.style.textShadow = layer.stroke
            ? '2px 2px 0 #000, -2px -2px 0 #000, 2px -2px 0 #000, -2px 2px 0 #000, 0 2px 0 #000, 0 -2px 0 #000, 2px 0 0 #000, -2px 0 0 #000'
            : '0 3px 10px rgba(0,0,0,0.6)';
        return el;
    }

    function calorieLayer(layer) {
        var card = document.createElement('div');
        card.className = 'calorie-nutrition-card' + (layer.theme ? ' theme-' + layer.theme : '');

        var header = document.createElement('div');
        header.className = 'calorie-header';
        if (layer.showFlame !== false) {
            var flame = document.createElement('div');
            flame.className = 'calorie-flame-icon';
            flame.textContent = '🔥';
            header.appendChild(flame);
        }
        var amountWrap = document.createElement('div');
        amountWrap.className = 'calorie-amount-wrap';
        var numRow = document.createElement('div');
        var num = document.createElement('span');
        num.className = 'calorie-number';
        num.textContent = layer.calories || 450;
        var unit = document.createElement('span');
        unit.className = 'calorie-unit';
        unit.textContent = 'kcal';
        numRow.appendChild(num);
        numRow.appendChild(unit);
        var sub = document.createElement('div');
        sub.className = 'calorie-subtitle';
        sub.textContent = layer.subtitle || 'Per Serving';
        amountWrap.appendChild(numRow);
        amountWrap.appendChild(sub);
        header.appendChild(amountWrap);
        card.appendChild(header);

        var macros = document.createElement('div');
        macros.className = 'calorie-macros-row';
        ['P: ' + (layer.protein || '24g'), 'C: ' + (layer.carbs || '45g'), 'F: ' + (layer.fat || '12g')].forEach(function (label) {
            var chip = document.createElement('span');
            chip.className = 'macro-chip';
            chip.textContent = label;
            macros.appendChild(chip);
        });
        card.appendChild(macros);
        return card;
    }

    function imageLayer(layer) {
        var img = document.createElement('img');
        img.className = 'studio-layer-image';
        img.alt = '';
        img.src = layer.url || '/images/annapoorna-logo.png';
        img.style.opacity = String((layer.opacity !== undefined ? layer.opacity : 100) / 100);
        return img;
    }

    function renderLayers(overlay, layers, scale) {
        overlay.innerHTML = '';
        (layers || []).forEach(function (layer) {
            if (!layer || layer.visible === false) return;
            var box = document.createElement('div');
            box.className = 'studio-layer';
            box.style.left = (layer.x !== undefined ? layer.x : 50) + '%';
            box.style.top = (layer.y !== undefined ? layer.y : 50) + '%';
            box.style.zIndex = String(layer.zIndex || 1);
            box.style.transform = 'translate(-50%, -50%) scale(' + scale + ')';
            if (layer.type === 'text') {
                box.appendChild(textLayer(layer));
            } else if (layer.type === 'calories') {
                box.appendChild(calorieLayer(layer));
            } else if (layer.type === 'logo' || layer.type === 'image') {
                var base = layer.type === 'logo' ? 120 : 160;
                var fallback = Math.max(layer.type === 'logo' ? 30 : 40, Math.round(base * ((layer.scale || 100) / 100)));
                box.style.width = (layer.widthPx || fallback) + 'px';
                box.appendChild(imageLayer(layer));
            }
            overlay.appendChild(box);
        });
    }

    function cropActive(studio, skip) {
        if (skip) return false;
        var crop = studio.crop;
        return !!(crop && crop.active && crop.width > 0 && crop.height > 0 && crop.width <= 100 && crop.height <= 100);
    }

    function styleMedia(el, studio, fitFallback, blurScale) {
        if (!el) return;
        var isVideo = el.tagName === 'VIDEO';
        var imageAdj = studio.imageAdjust || {};
        var videoAdj = studio.videoAdjust || {};
        var useBitmap = !isVideo && imageAdj.cropped && imageAdj.croppedData;
        if (useBitmap && el.getAttribute('src') !== imageAdj.croppedData) {
            el.src = imageAdj.croppedData;
        }

        el.style.position = 'absolute';
        el.style.left = '0';
        el.style.top = '0';
        el.style.right = 'auto';
        el.style.bottom = 'auto';
        el.style.maxWidth = 'none';
        el.style.maxHeight = 'none';
        el.style.transformOrigin = 'center center';

        var fit = studio.fitMode === 'cover' || studio.fitMode === 'contain' || studio.fitMode === 'fill'
            ? studio.fitMode
            : (fitFallback || 'contain');

        if (cropActive(studio, useBitmap)) {
            var crop = studio.crop;
            var wF = crop.width / 100;
            var hF = crop.height / 100;
            el.style.width = (100 / wF) + '%';
            el.style.height = (100 / hF) + '%';
            el.style.marginLeft = (-crop.x / wF) + '%';
            el.style.marginTop = (-crop.y / hF) + '%';
            el.style.objectFit = 'cover';
        } else {
            el.style.width = '100%';
            el.style.height = '100%';
            el.style.marginLeft = '0';
            el.style.marginTop = '0';
            el.style.objectFit = fit === 'fill' ? 'fill' : fit;
        }

        if (isVideo) {
            var scaleX = videoAdj.flipH ? -1 : 1;
            var scaleY = videoAdj.flipV ? -1 : 1;
            el.style.transform = 'rotate(' + (videoAdj.rotation || 0) + 'deg) scale(' + scaleX + ', ' + scaleY + ')';
            el.style.filter = mediaFilterCss(videoAdj, blurScale);
        } else {
            el.style.transform = imageAdjustTransform(imageAdj, stageAspectNumber(studio.aspectRatio), fit);
            el.style.filter = mediaFilterCss(videoAdj.brightness !== undefined ? videoAdj : imageAdj, blurScale);
        }

        Object.keys(ANIMATIONS).forEach(function (name) {
            el.classList.remove(ANIMATIONS[name]);
        });
        var anim = studio.videoAnimation;
        if (anim && ANIMATIONS[anim]) {
            el.style.setProperty('--anim-dur', (Number(studio.animationDuration) || 1) + 's');
            void el.offsetWidth;
            el.classList.add(ANIMATIONS[anim]);
        }
    }

    window.AnporStudio = {
        trimRange: function (studio) {
            var start = Number(studio && studio.trimStart);
            var end = Number(studio && studio.trimEnd);
            if (!isFinite(start) || !isFinite(end) || end <= start + 0.04) return null;
            return { start: start, end: end };
        },

        clear: function (host) {
            var overlay = directChild(host, 'studio-overlays');
            if (overlay) overlay.innerHTML = '';
        },

        apply: function (host, mediaEl, studio, options) {
            studio = studio || {};
            options = options || {};
            var overlay = options.overlayEl || ensureOverlay(host);
            if (overlay && options.overlayEl) {
                overlay.classList.add('studio-overlays');
            }
            var measure = options.measureEl || overlay || host;
            var width = measure && measure.clientWidth ? measure.clientWidth : (options.fallbackWidth || REFERENCE_WIDTH);
            var scale = width / REFERENCE_WIDTH;
            if (!isFinite(scale) || scale <= 0) scale = 1;
            styleMedia(mediaEl, studio, options.fitFallback, scale);
            if (overlay) renderLayers(overlay, studio.layers || [], scale);
            return overlay;
        }
    };
})();
