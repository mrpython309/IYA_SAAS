/**
 * Media Studio - Interactive Video Trimmer, Overlay Studio, Layer Customizer & Image Editing Suite
 * Supports: Video Trimming, Add Text, Add Logo, Add Images, Add Calories Information,
 *           Real-time Preview, On-Stage Direct Layer Delete, Proper Pointer Capture Dragging,
 *           Adaptive Blue Dotted Bounding Box, Full Image Tools (Crop, Rotate, Flip, Zoom).
 */
(function () {
    // Global Studio Controller
    var studioInstance = null;

    function containedMediaRect(containerW, containerH, mediaW, mediaH, fit) {
        if (!(containerW > 0) || !(containerH > 0)) {
            return { x: 0, y: 0, w: 1, h: 1 };
        }
        if (!(mediaW > 0) || !(mediaH > 0)) {
            return { x: 0, y: 0, w: containerW, h: containerH };
        }
        var scale = (fit === 'cover')
            ? Math.max(containerW / mediaW, containerH / mediaH)
            : Math.min(containerW / mediaW, containerH / mediaH);
        var w = mediaW * scale;
        var h = mediaH * scale;
        return {
            x: (containerW - w) / 2,
            y: (containerH - h) / 2,
            w: w,
            h: h
        };
    }

    function stageAspectNumber(aspectRatio) {
        if (aspectRatio === '9:16') return 9 / 16;
        if (aspectRatio === '4:3') return 4 / 3;
        if (aspectRatio === '1:1') return 1;
        return 16 / 9;
    }

    function canvasRatioFromLabel(label) {
        var text = String(label || '');
        if (text.indexOf('9:16') !== -1) return '9:16';
        if (text.indexOf('1:1') !== -1) return '1:1';
        if (text.indexOf('4:3') !== -1) return '4:3';
        if (text.indexOf('16:9') !== -1) return '16:9';
        return null;
    }

    function normalizeRotation(deg) {
        var n = Number(deg) || 0;
        n = ((n % 360) + 360) % 360;
        if (n > 180) n -= 360;
        return Math.round(n * 10) / 10;
    }

    // Scale a rotated frame so Fit keeps the whole picture visible and Fill still covers the canvas.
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

    function mediaFilterCss(adj) {
        adj = adj || {};
        var b = adj.brightness !== undefined ? adj.brightness : 100;
        var c = adj.contrast !== undefined ? adj.contrast : 100;
        var s = adj.saturation !== undefined ? adj.saturation : 100;
        var bl = adj.blur || 0;
        var o = adj.opacity !== undefined ? adj.opacity : 100;
        return 'brightness(' + b + '%) contrast(' + c + '%) saturate(' + s + '%) blur(' + bl + 'px) opacity(' + o + '%)';
    }

    function MediaStudioController() {
        var form = document.getElementById('media-studio-form');
        if (!form) return;

        var fileInput = document.getElementById('media-file-input');
        var dropzoneCard = document.getElementById('studio-dropzone');
        var fileBanner = document.getElementById('studio-file-banner');
        var fileNameDisplay = document.getElementById('file-banner-name');
        var fileSizeDisplay = document.getElementById('file-banner-size');
        var fileTypeDisplay = document.getElementById('file-banner-type');
        var btnChangeFile = document.getElementById('btn-change-file');
        var studioWorkspace = document.getElementById('media-studio-workspace');

        // Stage Elements
        var stageViewport = document.getElementById('stage-viewport-inner');
        var stageVideo = document.getElementById('stage-video-element');
        var stageImage = document.getElementById('stage-image-element');
        var overlaysContainer = document.getElementById('stage-overlays-container');
        var trimmerSection = document.getElementById('studio-trimmer-section');
        var imageTransformPanel = document.getElementById('imageTransformPanel');

        // Playback Controls
        var btnPlayClip = document.getElementById('btn-play-clip');
        var btnMuteToggle = document.getElementById('btn-mute-toggle');
        var timeMainCounter = document.getElementById('time-main-counter');
        var timeSecondaryTag = document.getElementById('time-secondary-tag');
        var loopTrimmedCheck = document.getElementById('loop-trimmed-check');

        // Trimming Timeline Elements (Bottom Timeline)
        var timelineTrack = document.getElementById('timeline-track');
        var timelineDimmedLeft = document.getElementById('timeline-dimmed-left');
        var timelineDimmedRight = document.getElementById('timeline-dimmed-right');
        var timelineActiveRange = document.getElementById('timeline-active-range');
        var timelineHandleLeft = document.getElementById('timeline-handle-left');
        var timelineHandleRight = document.getElementById('timeline-handle-right');
        var timelinePlayhead = document.getElementById('timeline-playhead');
        var readoutMarkIn = document.getElementById('readout-mark-in');
        var readoutMarkOut = document.getElementById('readout-mark-out');
        var readoutDuration = document.getElementById('readout-duration');
        var readoutTotal = document.getElementById('readout-total');
        var btnMarkIn = document.getElementById('btn-mark-in');
        var btnMarkOut = document.getElementById('btn-mark-out');
        var btnResetClip = document.getElementById('btn-reset-clip');
        var bottomBadgeLeft = document.getElementById('bottom-badge-left');
        var bottomBadgeRight = document.getElementById('bottom-badge-right');
        var bottomTrimRangeBadge = document.getElementById('bottom-trim-range-badge');

        // Card Interactive Timeline Dock (Right Side Panel - Clideo Style)
        var cardTimelineTrack = document.getElementById('card-timeline-track');
        var cardDimLeft = document.getElementById('card-dim-left');
        var cardDimRight = document.getElementById('card-dim-right');
        var cardActiveClip = document.getElementById('card-active-clip');
        var cardHandleLeft = document.getElementById('card-handle-left');
        var cardHandleRight = document.getElementById('card-handle-right');
        var cardTimelinePlayhead = document.getElementById('card-timeline-playhead');
        var cardDockSpan = document.getElementById('card-dock-span');
        var cardBadgeLeft = document.getElementById('card-badge-left');
        var cardBadgeRight = document.getElementById('card-badge-right');
        var cardRulerMid = document.getElementById('card-ruler-mid');
        var cardRulerEnd = document.getElementById('card-ruler-end');

        // Topbar Undo & Redo (Clideo Replica)
        var btnStudioUndo = document.getElementById('btn-studio-undo');
        var btnStudioRedo = document.getElementById('btn-studio-redo');

        // Aspect Ratio & Stage Tools
        var selectAspectRatio = document.getElementById('select-aspect-ratio');
        var btnToggleFit = document.getElementById('btn-toggle-fit');
        var btnToggleTheater = document.getElementById('btn-toggle-theater');
        var btnToggleFullscreen = document.getElementById('btn-toggle-fullscreen');
        var studioGrid = document.getElementById('studio-grid');

        // Tabs
        var tabButtons = document.querySelectorAll('.studio-tab-btn');
        var tabContents = document.querySelectorAll('.studio-tab-content');
        var layersStackList = document.getElementById('layers-stack-list');
        var layersCountBadge = document.getElementById('layers-count-badge');

        // In-Tab Removal Buttons
        var btnRemoveTextLayer = document.getElementById('btn-remove-text-layer');
        var btnRemoveLogoLayer = document.getElementById('btn-remove-logo-layer');
        var btnRemoveImageLayer = document.getElementById('btn-remove-image-layer');
        var btnRemoveCalorieLayer = document.getElementById('btn-remove-calorie-layer');
        var btnAddDefaultLogo = document.getElementById('btn-add-default-logo');
        var logoActiveTitle = document.getElementById('logo-active-title');
        var logoPillsList = document.getElementById('logo-pills-list');

        // Image Editing Suite Controls
        var btnRotateLeft90 = document.getElementById('btnRotateLeft90');
        var btnRotateRight90 = document.getElementById('btnRotateRight90');
        var btnFlipH = document.getElementById('btnFlipH');
        var btnFlipV = document.getElementById('btnFlipV');
        var imagePropRotation = document.getElementById('imagePropRotation');
        var rotateAngleVal = document.getElementById('rotateAngleVal');
        var btnZoomIn = document.getElementById('btnZoomIn');
        var btnZoomOut = document.getElementById('btnZoomOut');
        var imagePropZoom = document.getElementById('imagePropZoom');
        var zoomLevelVal = document.getElementById('zoomLevelVal');
        var btnResetZoom = document.getElementById('btnResetZoom');
        var btnResetAllImageAdjust = document.getElementById('btnResetAllImageAdjust');
        var btnOpenCropper = document.getElementById('btnOpenCropper');
        var btnResetCrop = document.getElementById('btnResetCrop');
        var imgDimensionsBadge = document.getElementById('imgDimensionsBadge');
        var cropStatusBadge = document.getElementById('cropStatusBadge');

        // Cropper Modal Elements (Universal Video & Image)
        var cropModal = document.getElementById('cropModal');
        var cropModalTitle = document.getElementById('cropModalTitle');
        var cropModalSub = document.getElementById('cropModalSub');
        var btnCloseCropperModal = document.getElementById('btnCloseCropperModal');
        var btnCancelCropperModal = document.getElementById('btnCancelCropperModal');
        var btnApplyCropConfirm = document.getElementById('btnApplyCropConfirm');
        var cropperImageWrapper = document.getElementById('cropperImageWrapper');
        var cropperImageSource = document.getElementById('cropperImageSource');
        var cropperVideoContainer = document.getElementById('cropperVideoContainer');
        var cropperVideoSource = document.getElementById('cropperVideoSource');
        var cropOverlayBox = document.getElementById('cropOverlayBox');
        var cropperSelectionBadge = document.getElementById('cropperSelectionBadge');
        var cropperRatioBadge = document.getElementById('cropperRatioBadge');
        var cropperZoomInBtn = document.getElementById('cropperZoomInBtn');
        var cropperZoomOutBtn = document.getElementById('cropperZoomOutBtn');
        var cropperRotLeftBtn = document.getElementById('cropperRotLeftBtn');
        var cropperRotRightBtn = document.getElementById('cropperRotRightBtn');
        var cropperFlipHBtn = document.getElementById('cropperFlipHBtn');
        var cropperFlipVBtn = document.getElementById('cropperFlipVBtn');
        var cropperResetBtn = document.getElementById('cropperResetBtn');

        // Video Crop Playback Scrubber Elements
        var cropVideoScrubberBar = document.getElementById('cropVideoScrubberBar');
        var btnCropVideoPlay = document.getElementById('btnCropVideoPlay');
        var cropVideoSeekSlider = document.getElementById('cropVideoSeekSlider');
        var cropVideoTimeTxt = document.getElementById('cropVideoTimeTxt');

        // Trimming Suite Master Tab Controls (Inside #tab-trimming)
        var tabInputStartTime = document.getElementById('tab-input-start-time');
        var tabInputEndTime = document.getElementById('tab-input-end-time');
        var tabBtnSetStartCurr = document.getElementById('tab-btn-set-start-curr');
        var tabBtnSetEndCurr = document.getElementById('tab-btn-set-end-curr');
        var nudgeStartMinus1 = document.getElementById('nudge-start-minus-1');
        var nudgeStartMinus01 = document.getElementById('nudge-start-minus-01');
        var nudgeStartPlus01 = document.getElementById('nudge-start-plus-01');
        var nudgeStartPlus1 = document.getElementById('nudge-start-plus-1');
        var nudgeEndMinus1 = document.getElementById('nudge-end-minus-1');
        var nudgeEndMinus01 = document.getElementById('nudge-end-minus-01');
        var nudgeEndPlus01 = document.getElementById('nudge-end-plus-01');
        var nudgeEndPlus1 = document.getElementById('nudge-end-plus-1');
        var tabBtnResetTrim = document.getElementById('tab-btn-reset-trim');
        var tabReadoutDuration = document.getElementById('tab-readout-duration');
        var tabReadoutOriginal = document.getElementById('tab-readout-original');
        var tabTrimHeaderBadge = document.getElementById('tab-trim-header-badge');
        var tabBtnPlayTrim = document.getElementById('tab-btn-play-trim');
        var tabLoopCheck = document.getElementById('tab-loop-check');

        // Active Crop Banner in Transform Tab
        var activeCropBanner = document.getElementById('active-crop-banner');
        var activeCropInfoText = document.getElementById('active-crop-info-text');
        var btnRevertCropTransform = document.getElementById('btn-revert-crop-transform');

        // Hidden Inputs
        var inputTrimStart = document.getElementById('input-trim-start');
        var inputTrimEnd = document.getElementById('input-trim-end');
        var inputStudioData = document.getElementById('input-studio-data');
        var inputCompositeImage = document.getElementById('input-composite-image');
        var inputMethodSpoof = document.getElementById('input-method-spoof');
        var inputMediaName = document.getElementById('name') || document.getElementById('studio-input-name');

        var config = window.MEDIA_STUDIO_CONFIG || {};

        // Cropper instance reference
        var cropperInstance = null;
        var originalMediaSrc = null;
        var cropperFlipH = false;
        var cropperFlipV = false;

        // Video Crop Box Interaction State
        var currentCropRatio = NaN;
        var currentCropRatioLabel = 'Freeform';
        var cropBoxState = {
            x: 5,
            y: 5,
            width: 90,
            height: 90
        };

        // Studio Internal State
        var state = {
            isEdit: config.isEdit || false,
            mediaType: config.mediaType || 'none', // 'video', 'image', 'none'
            mediaUrl: config.mediaUrl || null,
            duration: config.duration || 0,
            trimStart: (config.trimStart !== null && config.trimStart !== undefined) ? parseFloat(config.trimStart) : 0,
            trimEnd: (config.trimEnd !== null && config.trimEnd !== undefined) ? parseFloat(config.trimEnd) : (config.duration || 0),
            isPlaying: false,
            loopTrimmed: true,
            fitMode: config.fitMode || 'contain', // 'contain' or 'cover'
            aspectRatio: config.aspectRatio || '16:9',
            selectedLayerId: null,
            layers: (config.studioData && config.studioData.layers) ? config.studioData.layers : [],
            crop: (config.studioData && config.studioData.crop) ? Object.assign({
                active: false,
                x: 0,
                y: 0,
                width: 100,
                height: 100,
                aspectRatio: null,
                aspectRatioLabel: 'Freeform'
            }, config.studioData.crop) : {
                active: false,
                x: 0,
                y: 0,
                width: 100,
                height: 100,
                aspectRatio: null,
                aspectRatioLabel: 'Freeform'
            },
            imageAdjust: (config.studioData && config.studioData.imageAdjust) ? Object.assign({
                rotation: 0,
                flipH: false,
                flipV: false,
                zoom: 100,
                cropped: false,
                croppedData: null,
                cropWidth: null,
                cropHeight: null
            }, config.studioData.imageAdjust) : {
                rotation: 0,
                flipH: false,
                flipV: false,
                zoom: 100,
                cropped: false,
                croppedData: null,
                cropWidth: null,
                cropHeight: null
            },
            videoAdjust: (config.studioData && config.studioData.videoAdjust) ? Object.assign({
                rotation: 0,
                flipH: false,
                flipV: false,
                brightness: 100,
                contrast: 100,
                saturation: 100,
                blur: 0,
                opacity: 100
            }, config.studioData.videoAdjust) : {
                rotation: 0,
                flipH: false,
                flipV: false,
                brightness: 100,
                contrast: 100,
                saturation: 100,
                blur: 0,
                opacity: 100
            },
            videoAnimation: (config.studioData && config.studioData.videoAnimation) || 'none',
            animationDuration: (config.studioData && config.studioData.animationDuration) || 1.0,
            layersPinnedToPicture: !!(config.studioData && config.studioData.layersPinnedToPicture)
        };

        var pinInProgress = false;

        // Helper: Format Seconds to MM:SS
        function formatTime(seconds) {
            if (isNaN(seconds) || seconds === null || seconds === undefined || seconds < 0) {
                seconds = 0;
            }
            var totalSec = Math.round(seconds);
            var mins = Math.floor(totalSec / 60);
            var secs = totalSec % 60;
            return (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
        }

        // Helper: Format Seconds to MM:SS.s (High Precision for Steppers)
        function formatTimePrecision(seconds) {
            if (isNaN(seconds) || seconds === null || seconds === undefined || seconds < 0) {
                seconds = 0;
            }
            var mins = Math.floor(seconds / 60);
            var secs = seconds % 60;
            var secsFixed = secs.toFixed(1);
            if (secs < 10) secsFixed = '0' + secsFixed;
            return (mins < 10 ? '0' : '') + mins + ':' + secsFixed;
        }

        // Helper: Parse MM:SS or seconds string into float
        function parseTimeInput(str) {
            if (!str || typeof str !== 'string') return 0;
            str = str.trim();
            if (str.indexOf(':') !== -1) {
                var parts = str.split(':');
                var mins = parseFloat(parts[0]) || 0;
                var secs = parseFloat(parts[1]) || 0;
                return (mins * 60) + secs;
            }
            return parseFloat(str) || 0;
        }

        function findLayer(id) {
            return state.layers.find(function (l) { return l.id === id; });
        }

        function findLayerByType(type) {
            return state.layers.find(function (l) { return l.type === type; });
        }

        // Initialize or Reveal Studio
        function setImageEditLayout(active) {
            var stageCard = stageViewport ? stageViewport.closest('.studio-stage-card') : null;
            if (stageCard) {
                stageCard.classList.remove('image-edit-mode');
                stageCard.classList.toggle('image-view-mode', !!active);
            }
            document.querySelectorAll('.video-trim-suite').forEach(function (el) {
                el.style.display = active ? 'none' : '';
            });
        }

        function currentMediaPixels() {
            if (state.mediaType === 'video' && stageVideo && stageVideo.videoWidth) {
                return { w: stageVideo.videoWidth, h: stageVideo.videoHeight };
            }
            if (stageImage && stageImage.naturalWidth) {
                return { w: stageImage.naturalWidth, h: stageImage.naturalHeight };
            }
            return null;
        }

        function applyStageRatioVar() {
            var ratio = stageAspectNumber(state.aspectRatio);
            if (stageViewport) stageViewport.style.setProperty('--stage-ratio', String(ratio));
            var frame = document.getElementById('broadcast-preview-frame');
            if (frame) {
                frame.style.setProperty('--preview-ratio', String(ratio));
                frame.style.aspectRatio = (state.aspectRatio || '16:9').replace(':', ' / ');
            }
        }

        function syncAspectRatioChrome() {
            var ratio = state.aspectRatio || '16:9';
            state.aspectRatio = ratio;
            if (selectAspectRatio) {
                var hasOption = false;
                for (var i = 0; i < selectAspectRatio.options.length; i++) {
                    if (selectAspectRatio.options[i].value === ratio) hasOption = true;
                }
                if (hasOption) selectAspectRatio.value = ratio;
            }
            if (stageViewport) {
                stageViewport.classList.remove('ratio-16-9', 'ratio-9-16', 'ratio-4-3', 'ratio-1-1');
                stageViewport.classList.add('ratio-' + ratio.replace(':', '-'));
            }
            applyStageRatioVar();

            var cover = state.fitMode === 'cover';
            if (stageVideo) stageVideo.classList.toggle('fit-cover', cover);
            if (stageImage) stageImage.classList.toggle('fit-cover', cover);
            if (btnToggleFit) btnToggleFit.textContent = cover ? '⛶ Cover' : '⛶ Contain';
            var fillBtn = document.getElementById('btn-mode-fill');
            var fitBtn = document.getElementById('btn-mode-fit');
            if (fillBtn) fillBtn.classList.toggle('active', cover);
            if (fitBtn) fitBtn.classList.toggle('active', !cover);
            if (stageViewport && stageViewport.parentElement) {
                stageViewport.parentElement.classList.toggle('fit-cover-frame', cover);
            }
            layoutImageStage();
        }

        function layoutImageStage() {
            if (!stageViewport) return;
            var stageCard = stageCardEl();
            var imageMode = !!(stageCard && stageCard.classList.contains('image-edit-mode'));
            if (!imageMode) {
                if (stageViewport.style.width) stageViewport.style.width = '';
                if (stageViewport.style.height) stageViewport.style.height = '';
                stageViewport.removeAttribute('data-stage-layout');
                return;
            }
            var outer = stageViewport.parentElement;
            if (!outer) return;
            var styles = window.getComputedStyle(outer);
            var padX = (parseFloat(styles.paddingLeft) || 0) + (parseFloat(styles.paddingRight) || 0);
            var padY = (parseFloat(styles.paddingTop) || 0) + (parseFloat(styles.paddingBottom) || 0);
            var availW = Math.max(40, outer.clientWidth - padX);
            var availH = Math.max(40, outer.clientHeight - padY);
            var ratio = stageAspectNumber(state.aspectRatio);
            var cover = state.fitMode === 'cover';
            var layoutKey = Math.round(availW) + 'x' + Math.round(availH) + '@' + ratio + (cover ? ':cover' : ':fit');
            if (stageViewport.getAttribute('data-stage-layout') === layoutKey) return;
            var width = availW;
            var height = width / ratio;
            if (cover) {
                if (height < availH) {
                    height = availH;
                    width = height * ratio;
                }
            } else if (height > availH) {
                height = availH;
                width = height * ratio;
            }
            stageViewport.style.width = Math.max(40, Math.floor(width)) + 'px';
            stageViewport.style.height = Math.max(40, Math.floor(height)) + 'px';
            stageViewport.setAttribute('data-stage-layout', layoutKey);
            ensureImageStageObserver();
        }

        var imageStageObserver = null;
        function ensureImageStageObserver() {
            if (imageStageObserver || typeof ResizeObserver === 'undefined' || !stageViewport || !stageViewport.parentElement) return;
            imageStageObserver = new ResizeObserver(function () {
                layoutImageStage();
            });
            imageStageObserver.observe(stageViewport.parentElement);
        }

        function stageCardEl() {
            return stageViewport ? stageViewport.closest('.studio-stage-card') : null;
        }

        function remapLayersToFittedStage(before, after, oldContent, newContent) {
            if (!before.width || !before.height || !after.width || !after.height) return;
            if (!oldContent.w || !oldContent.h || !newContent.w || !newContent.h) return;
            var sizeScale = newContent.w / oldContent.w;
            state.layers.forEach(function (layer) {
                var sx = ((layer.x !== undefined ? layer.x : 50) / 100) * before.width;
                var sy = ((layer.y !== undefined ? layer.y : 50) / 100) * before.height;
                var relX = (sx - oldContent.x) / oldContent.w;
                var relY = (sy - oldContent.y) / oldContent.h;
                var nx = newContent.x + relX * newContent.w;
                var ny = newContent.y + relY * newContent.h;
                layer.x = Math.round((nx / after.width) * 1000) / 10;
                layer.y = Math.round((ny / after.height) * 1000) / 10;
                if (layer.widthPx && Math.abs(sizeScale - 1) > 0.02) {
                    var nextW = Math.max(30, Math.round(layer.widthPx * sizeScale));
                    if (layer.type === 'logo') layer.scale = Math.round((nextW / 120) * 100);
                    else if (layer.type === 'image') layer.scale = Math.round((nextW / 160) * 100);
                    layer.widthPx = nextW;
                }
                if (layer.fontSize && Math.abs(sizeScale - 1) > 0.02) {
                    layer.fontSize = Math.max(10, Math.round(layer.fontSize * sizeScale));
                }
            });
        }

        function contentRectForBox(box, media) {
            var cropOn = state.crop && state.crop.active && state.crop.width > 0 && state.crop.height > 0;
            if (cropOn || !media) {
                return { x: 0, y: 0, w: box.width, h: box.height };
            }
            return containedMediaRect(box.width, box.height, media.w, media.h, state.fitMode === 'cover' ? 'cover' : 'contain');
        }

        // Grow the picture to the selected aspect ratio and keep overlays stuck to the video.
        function fitStageAndPinLayers() {
            if (!stageViewport) return;
            var stageCard = stageCardEl();
            if (stageCard && stageCard.classList.contains('image-edit-mode')) {
                layoutImageStage();
                requestAnimationFrame(function () { layoutImageStage(); });
                state.layersPinnedToPicture = true;
                return;
            }
            if (state.layersPinnedToPicture || pinInProgress) return;
            var media = currentMediaPixels();
            if (!media) return;
            if (stageCard) stageCard.classList.remove('stage-roomy');
            var before = stageViewport.getBoundingClientRect();
            if (before.width < 40 || before.height < 40) return;

            pinInProgress = true;
            var oldContent = contentRectForBox(before, media);
            if (stageCard) stageCard.classList.add('stage-roomy');
            applyStageRatioVar();

            var after = stageViewport.getBoundingClientRect();
            var finish = function (fitted) {
                var newContent = contentRectForBox(fitted, media);
                remapLayersToFittedStage(before, fitted, oldContent, newContent);
                state.layersPinnedToPicture = true;
                pinInProgress = false;
                renderOverlays();
                syncStudioDataInput();
                if (historyStack.length === 0) captureSnapshot('initial');
            };

            if (Math.abs(after.width - before.width) < 2 && Math.abs(after.height - before.height) < 2) {
                requestAnimationFrame(function () {
                    finish(stageViewport.getBoundingClientRect());
                });
                return;
            }
            finish(after);
        }

        function prepareStageChrome() {
            syncAspectRatioChrome();
            var stageCard = stageCardEl();
            if (!stageCard) return;
            if (state.layersPinnedToPicture) stageCard.classList.add('stage-roomy');
            else stageCard.classList.remove('stage-roomy');
        }

        function initializeStudio() {
            if (state.mediaType !== 'none' && state.mediaUrl) {
                if (dropzoneCard) dropzoneCard.style.display = 'none';
                if (fileBanner) fileBanner.style.display = 'flex';
                if (studioWorkspace) studioWorkspace.style.display = 'flex';

                if (state.mediaType === 'video') {
                    if (stageImage) {
                        stageImage.style.display = 'none';
                        stageImage.style.transform = '';
                    }
                    if (stageVideo) {
                        stageVideo.style.display = 'block';
                        stageVideo.src = state.mediaUrl;
                        stageVideo.currentTime = state.trimStart || 0;
                    }
                    if (trimmerSection) trimmerSection.style.display = 'block';
                    if (imageTransformPanel) imageTransformPanel.style.display = 'none';
                    setImageEditLayout(false);
                    if (btnPlayClip) btnPlayClip.style.display = 'inline-flex';
                    if (timeMainCounter && timeMainCounter.parentElement) {
                        timeMainCounter.parentElement.style.display = 'inline-flex';
                    }
                    applyVideoAdjustments();
                } else {
                    if (stageVideo) {
                        stageVideo.pause();
                        stageVideo.style.display = 'none';
                    }
                    if (stageImage) {
                        stageImage.style.display = 'block';
                        var activeSrc = (state.imageAdjust && state.imageAdjust.cropped && state.imageAdjust.croppedData)
                            ? state.imageAdjust.croppedData
                            : state.mediaUrl;
                        stageImage.src = activeSrc;
                    }
                    if (trimmerSection) trimmerSection.style.display = 'none';
                    if (imageTransformPanel) imageTransformPanel.style.display = 'block';
                    setImageEditLayout(true);
                    if (btnPlayClip) btnPlayClip.style.display = 'none';
                    if (timeMainCounter && timeMainCounter.parentElement) {
                        timeMainCounter.parentElement.style.display = 'none';
                    }
                    applyImageAdjustments();
                }

                renderOverlays();
                updateLayersListUI();
                updateInTabRemoveButtons();
                updateTimelineUI();
                updateTimeDisplay();
                prepareStageChrome();
                fitStageAndPinLayers();
                if (historyStack.length === 0 && !pinInProgress) {
                    captureSnapshot('initial');
                }
            } else {
                if (dropzoneCard) dropzoneCard.style.display = 'block';
                if (fileBanner) fileBanner.style.display = 'none';
                if (studioWorkspace) studioWorkspace.style.display = 'none';
                if (imageTransformPanel) imageTransformPanel.style.display = 'none';
                if (trimmerSection) trimmerSection.style.display = 'none';
                setImageEditLayout(false);
            }
        }

        // File Selection Handlers
        if (fileInput) {
            fileInput.addEventListener('change', function (e) {
                var file = e.target.files && e.target.files[0];
                if (file) {
                    handleSelectedFile(file);
                }
            });
        }

        if (dropzoneCard) {
            dropzoneCard.addEventListener('click', function (e) {
                if (fileInput && e.target !== fileInput) {
                    fileInput.click();
                }
            });

            dropzoneCard.addEventListener('dragover', function (e) {
                e.preventDefault();
                dropzoneCard.classList.add('dragover');
            });

            dropzoneCard.addEventListener('dragleave', function () {
                dropzoneCard.classList.remove('dragover');
            });

            dropzoneCard.addEventListener('drop', function (e) {
                e.preventDefault();
                dropzoneCard.classList.remove('dragover');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    if (fileInput) fileInput.files = e.dataTransfer.files;
                    handleSelectedFile(e.dataTransfer.files[0]);
                }
            });
        }

        if (btnChangeFile) {
            btnChangeFile.addEventListener('click', function () {
                if (fileInput) fileInput.click();
            });
        }

        function handleSelectedFile(file) {
            var isVideo = file.type.startsWith('video/') || /\.(mp4|webm|mov|ogg)$/i.test(file.name);
            var isImage = file.type.startsWith('image/') || /\.(jpg|jpeg|png|webp|gif)$/i.test(file.name);

            if (!isVideo && !isImage) {
                alert('Please select a supported video or image file.');
                return;
            }

            // Auto-fill Title if empty
            if (inputMediaName && (!inputMediaName.value || inputMediaName.value.trim() === '')) {
                var nameWithoutExt = file.name.replace(/\.[^/.]+$/, '').replace(/[-_]/g, ' ');
                inputMediaName.value = nameWithoutExt.charAt(0).toUpperCase() + nameWithoutExt.slice(1);
            }

            // Update file banner
            if (fileNameDisplay) fileNameDisplay.textContent = file.name;
            var sizeMB = (file.size / (1024 * 1024)).toFixed(2);
            if (fileSizeDisplay) fileSizeDisplay.textContent = sizeMB + ' MB';
            if (fileTypeDisplay) fileTypeDisplay.textContent = file.type || (isVideo ? 'video' : 'image');

            // Object URL for instant real-time stage display
            var objectUrl = URL.createObjectURL(file);
            state.mediaUrl = objectUrl;
            originalMediaSrc = objectUrl;
            state.mediaType = isVideo ? 'video' : 'image';

            // Reset image adjustments on fresh file upload
            state.imageAdjust = {
                rotation: 0,
                flipH: false,
                flipV: false,
                zoom: 100,
                cropped: false,
                croppedData: null,
                cropWidth: null,
                cropHeight: null
            };
            if (inputCompositeImage) inputCompositeImage.value = '';

            // Auto pre-seed calorie card if Food & Nutrition category
            var catSelect = document.getElementById('category');
            if (catSelect && catSelect.value === 'Food & Nutrition' && !findLayerByType('calories')) {
                addCaloriesLayer({
                    calories: 450,
                    subtitle: 'Per Serving',
                    protein: '24g',
                    carbs: '45g',
                    fat: '12g',
                    theme: 'dark-glass',
                    showFlame: true,
                    x: 60,
                    y: 65,
                    zIndex: 10
                });
            }

            if (isVideo) {
                stageVideo.src = objectUrl;
                stageVideo.onloadedmetadata = function () {
                    state.duration = stageVideo.duration || 10;
                    state.trimStart = 0;
                    state.trimEnd = state.duration;
                    updateTimelineUI();
                    updateTimeDisplay();
                    historyStack = [];
                    historyIndex = -1;
                    captureSnapshot('initial');
                };
            } else {
                stageImage.src = objectUrl;
                stageImage.onload = function () {
                    applyImageAdjustments();
                    fitStageAndPinLayers();
                    historyStack = [];
                    historyIndex = -1;
                    captureSnapshot('initial');
                };
            }

            // Reveal studio workspace immediately
            initializeStudio();
        }

        // ==========================================
        // VIDEO TRIMMING & PLAYBACK LOGIC
        // ==========================================
        if (stageVideo) {
            stageVideo.addEventListener('loadedmetadata', function () {
                if (!state.duration || state.duration <= 0) {
                    state.duration = stageVideo.duration;
                }
                if (!state.trimEnd || state.trimEnd > state.duration || state.trimEnd === 0) {
                    state.trimEnd = state.duration;
                }
                updateTimelineUI();
                updateTimeDisplay();
                fitStageAndPinLayers();
            });

            stageVideo.addEventListener('timeupdate', function () {
                if (state.mediaType !== 'video') return;

                var cur = stageVideo.currentTime;

                // When playing trimmed clip, check bounds
                if (state.isPlaying) {
                    if (cur >= state.trimEnd) {
                        if (state.loopTrimmed) {
                            stageVideo.currentTime = state.trimStart;
                            stageVideo.play();
                        } else {
                            stageVideo.pause();
                            stageVideo.currentTime = state.trimEnd;
                            state.isPlaying = false;
                            updatePlayButtonUI();
                        }
                    } else if (cur < state.trimStart) {
                        stageVideo.currentTime = state.trimStart;
                    }
                }

                updateTimeDisplay();
                updatePlayheadPosition();
            });

            stageVideo.addEventListener('pause', function () {
                state.isPlaying = false;
                updatePlayButtonUI();
                updateTimeDisplay();
            });

            stageVideo.addEventListener('play', function () {
                state.isPlaying = true;
                updatePlayButtonUI();
            });
        }

        // ==========================================
        // SYNCHRONIZED PLAY TRIMMED CLIP HANDLERS
        // ==========================================
        function updatePlayButtonUI() {
            var isPlaying = state.isPlaying;
            var playBtns = [
                btnPlayClip,
                tabBtnPlayTrim,
                document.getElementById('btn-play-clip'),
                document.getElementById('tab-btn-play-trim')
            ].filter(function (btn, idx, self) {
                return btn && self.indexOf(btn) === idx;
            });

            playBtns.forEach(function (btn) {
                if (isPlaying) {
                    btn.innerHTML = '<span>⏸</span> Pause Clip';
                    btn.style.background = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)';
                    btn.style.color = '#ffffff';
                    btn.style.boxShadow = '0 0 15px rgba(239, 68, 68, 0.4)';
                } else {
                    btn.innerHTML = '<span>▶</span> Play Trimmed Clip';
                    btn.style.background = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)';
                    btn.style.color = '#000000';
                    btn.style.boxShadow = '0 4px 12px rgba(245, 158, 11, 0.25)';
                }
            });
        }

        function togglePlayTrimmed() {
            if (state.mediaType !== 'video' || !stageVideo) return;
            if (state.isPlaying) {
                stageVideo.pause();
                state.isPlaying = false;
                updatePlayButtonUI();
            } else {
                if (stageVideo.currentTime < state.trimStart || stageVideo.currentTime >= state.trimEnd) {
                    stageVideo.currentTime = state.trimStart;
                }
                stageVideo.play().then(function () {
                    state.isPlaying = true;
                    updatePlayButtonUI();
                }).catch(function () {});
            }
        }

        document.querySelectorAll('#btn-play-clip, #tab-btn-play-trim').forEach(function (btn) {
            btn.addEventListener('click', togglePlayTrimmed);
        });

        if (btnMuteToggle) {
            btnMuteToggle.addEventListener('click', function () {
                if (!stageVideo) return;
                stageVideo.muted = !stageVideo.muted;
                btnMuteToggle.textContent = stageVideo.muted ? '🔇' : '🔊';
            });
        }

        if (loopTrimmedCheck) {
            loopTrimmedCheck.addEventListener('change', function () {
                state.loopTrimmed = loopTrimmedCheck.checked;
                if (tabLoopCheck) tabLoopCheck.checked = loopTrimmedCheck.checked;
            });
        }

        if (tabLoopCheck) {
            tabLoopCheck.addEventListener('change', function () {
                state.loopTrimmed = tabLoopCheck.checked;
                if (loopTrimmedCheck) loopTrimmedCheck.checked = tabLoopCheck.checked;
            });
        }

        function updateTimeDisplay() {
            if (state.mediaType !== 'video') return;

            var trimDuration = Math.max(0, state.trimEnd - state.trimStart);
            var currentVideoTime = (stageVideo && stageVideo.currentTime) ? stageVideo.currentTime : 0;
            var elapsed = Math.max(0, Math.min(trimDuration, currentVideoTime - state.trimStart));

            var elapsedStr = formatTimePrecision(elapsed);
            var durationStr = formatTimePrecision(trimDuration);
            var totalStr = formatTimePrecision(state.duration);

            if (timeMainCounter) {
                if (state.isPlaying) {
                    timeMainCounter.textContent = elapsedStr + ' / ' + durationStr;
                } else {
                    timeMainCounter.textContent = durationStr;
                }
            }

            if (timeSecondaryTag) {
                timeSecondaryTag.textContent = '(Duration: ' + durationStr + ')';
            }

            if (readoutMarkIn) readoutMarkIn.textContent = formatTimePrecision(state.trimStart);
            if (readoutMarkOut) readoutMarkOut.textContent = formatTimePrecision(state.trimEnd);
            if (readoutDuration) readoutDuration.textContent = durationStr;
            if (readoutTotal) readoutTotal.textContent = totalStr;

            if (inputTrimStart) inputTrimStart.value = state.trimStart.toFixed(2);
            if (inputTrimEnd) inputTrimEnd.value = state.trimEnd.toFixed(2);

            // Synchronize Trimming Tab Controls
            if (tabTrimHeaderBadge) tabTrimHeaderBadge.textContent = durationStr;
            if (tabReadoutDuration) tabReadoutDuration.textContent = durationStr;
            if (tabReadoutOriginal) tabReadoutOriginal.textContent = '(Total: ' + totalStr + ')';

            if (tabInputStartTime && document.activeElement !== tabInputStartTime) {
                tabInputStartTime.value = formatTimePrecision(state.trimStart);
            }
            if (tabInputEndTime && document.activeElement !== tabInputEndTime) {
                tabInputEndTime.value = formatTimePrecision(state.trimEnd);
            }

            // Synchronize Card Timeline Dock Readouts
            if (cardDockSpan) cardDockSpan.textContent = formatTimePrecision(state.trimStart) + ' – ' + formatTimePrecision(state.trimEnd);
            if (cardBadgeLeft) cardBadgeLeft.textContent = formatTimePrecision(state.trimStart);
            if (cardBadgeRight) cardBadgeRight.textContent = formatTimePrecision(state.trimEnd);

            // Bottom Timeline Readouts
            if (bottomTrimRangeBadge) bottomTrimRangeBadge.textContent = formatTimePrecision(state.trimStart) + ' – ' + formatTimePrecision(state.trimEnd);
            if (bottomBadgeLeft) bottomBadgeLeft.textContent = formatTimePrecision(state.trimStart);
            if (bottomBadgeRight) bottomBadgeRight.textContent = formatTimePrecision(state.trimEnd);

            // Ruler Ticks
            if (cardRulerMid) cardRulerMid.textContent = formatTime(state.duration / 2);
            if (cardRulerEnd) cardRulerEnd.textContent = formatTime(state.duration);
        }

        function updateTimelineUI() {
            if (state.mediaType !== 'video' || state.duration <= 0) return;

            var startPct = Math.max(0, Math.min(100, (state.trimStart / state.duration) * 100));
            var endPct = Math.max(0, Math.min(100, (state.trimEnd / state.duration) * 100));
            var widthPct = Math.max(0, endPct - startPct);

            // 1. Bottom Timeline Track Updates
            if (timelineDimmedLeft) timelineDimmedLeft.style.width = startPct + '%';
            if (timelineActiveRange) {
                timelineActiveRange.style.left = startPct + '%';
                timelineActiveRange.style.width = widthPct + '%';
            }
            if (timelineDimmedRight) {
                timelineDimmedRight.style.left = endPct + '%';
                timelineDimmedRight.style.width = (100 - endPct) + '%';
            }
            if (timelineHandleLeft) timelineHandleLeft.style.left = startPct + '%';
            if (timelineHandleRight) timelineHandleRight.style.left = endPct + '%';

            // 2. Card Timeline Dock Updates (Right-Side Trimming Card)
            if (cardDimLeft) cardDimLeft.style.width = startPct + '%';
            if (cardActiveClip) {
                cardActiveClip.style.left = startPct + '%';
                cardActiveClip.style.width = widthPct + '%';
            }
            if (cardDimRight) {
                cardDimRight.style.left = endPct + '%';
                cardDimRight.style.width = (100 - endPct) + '%';
            }
            if (cardHandleLeft) cardHandleLeft.style.left = startPct + '%';
            if (cardHandleRight) cardHandleRight.style.left = endPct + '%';

            updatePlayheadPosition();
        }

        function updatePlayheadPosition() {
            if (state.mediaType !== 'video' || state.duration <= 0) return;
            var curTime = (stageVideo && stageVideo.currentTime) ? stageVideo.currentTime : state.trimStart;
            var pct = Math.max(0, Math.min(100, (curTime / state.duration) * 100));
            if (timelinePlayhead) timelinePlayhead.style.left = pct + '%';
            if (cardTimelinePlayhead) cardTimelinePlayhead.style.left = pct + '%';
        }

        // ==========================================
        // UNDO / REDO HISTORY SYSTEM (CLIDEO STYLE)
        // ==========================================
        var historyStack = [];
        var historyIndex = -1;
        var isUndoingOrRedoing = false;

        function captureSnapshot(actionName) {
            if (isUndoingOrRedoing) return;

            var snapshot = {
                action: actionName || 'edit',
                trimStart: state.trimStart,
                trimEnd: state.trimEnd,
                crop: JSON.parse(JSON.stringify(state.crop || {})),
                videoAdjust: JSON.parse(JSON.stringify(state.videoAdjust || {})),
                videoAnimation: state.videoAnimation || 'none',
                animationDuration: state.animationDuration || 1.0,
                layers: JSON.parse(JSON.stringify(state.layers || [])),
                fitMode: state.fitMode,
                aspectRatio: state.aspectRatio,
                imageAdjust: {
                    rotation: state.imageAdjust.rotation || 0,
                    flipH: !!state.imageAdjust.flipH,
                    flipV: !!state.imageAdjust.flipV,
                    zoom: state.imageAdjust.zoom || 100,
                    cropped: !!state.imageAdjust.cropped,
                    croppedData: state.imageAdjust.croppedData || null,
                    cropWidth: state.imageAdjust.cropWidth || null,
                    cropHeight: state.imageAdjust.cropHeight || null
                }
            };

            if (historyIndex < historyStack.length - 1) {
                historyStack = historyStack.slice(0, historyIndex + 1);
            }

            if (historyStack.length > 0) {
                var prev = historyStack[historyStack.length - 1];
                if (prev.trimStart === snapshot.trimStart &&
                    prev.trimEnd === snapshot.trimEnd &&
                    JSON.stringify(prev.crop) === JSON.stringify(snapshot.crop) &&
                    JSON.stringify(prev.videoAdjust) === JSON.stringify(snapshot.videoAdjust) &&
                    JSON.stringify(prev.layers) === JSON.stringify(snapshot.layers) &&
                    prev.fitMode === snapshot.fitMode &&
                    prev.aspectRatio === snapshot.aspectRatio &&
                    prev.imageAdjust && snapshot.imageAdjust &&
                    prev.imageAdjust.rotation === snapshot.imageAdjust.rotation &&
                    prev.imageAdjust.flipH === snapshot.imageAdjust.flipH &&
                    prev.imageAdjust.flipV === snapshot.imageAdjust.flipV &&
                    prev.imageAdjust.zoom === snapshot.imageAdjust.zoom &&
                    prev.imageAdjust.cropped === snapshot.imageAdjust.cropped &&
                    prev.imageAdjust.croppedData === snapshot.imageAdjust.croppedData) {
                    return;
                }
            }

            historyStack.push(snapshot);
            if (historyStack.length > 50) {
                historyStack.shift();
            }
            historyIndex = historyStack.length - 1;
            updateHistoryButtonsUI();
        }

        function restoreSnapshot(snapshot) {
            if (!snapshot) return;
            isUndoingOrRedoing = true;

            state.trimStart = snapshot.trimStart;
            state.trimEnd = snapshot.trimEnd;
            state.crop = JSON.parse(JSON.stringify(snapshot.crop || {}));
            state.videoAdjust = JSON.parse(JSON.stringify(snapshot.videoAdjust || {}));
            state.videoAnimation = snapshot.videoAnimation || 'none';
            state.animationDuration = snapshot.animationDuration || 1.0;
            state.layers = JSON.parse(JSON.stringify(snapshot.layers || []));
            state.fitMode = snapshot.fitMode || 'contain';
            state.aspectRatio = snapshot.aspectRatio || '16:9';
            if (snapshot.imageAdjust) {
                state.imageAdjust.rotation = snapshot.imageAdjust.rotation || 0;
                state.imageAdjust.flipH = !!snapshot.imageAdjust.flipH;
                state.imageAdjust.flipV = !!snapshot.imageAdjust.flipV;
                state.imageAdjust.zoom = snapshot.imageAdjust.zoom || 100;
                state.imageAdjust.cropped = !!snapshot.imageAdjust.cropped;
                state.imageAdjust.croppedData = snapshot.imageAdjust.croppedData || null;
                state.imageAdjust.cropWidth = snapshot.imageAdjust.cropWidth || null;
                state.imageAdjust.cropHeight = snapshot.imageAdjust.cropHeight || null;
                if (state.mediaType === 'image' && stageImage) {
                    var restoredSrc = (state.imageAdjust.cropped && state.imageAdjust.croppedData)
                        ? state.imageAdjust.croppedData
                        : (originalMediaSrc || state.mediaUrl);
                    if (restoredSrc && stageImage.src !== restoredSrc) stageImage.src = restoredSrc;
                }
                if (inputCompositeImage) {
                    inputCompositeImage.value = (state.imageAdjust.cropped && state.imageAdjust.croppedData)
                        ? state.imageAdjust.croppedData
                        : '';
                }
            }

            if (stageVideo) {
                stageVideo.currentTime = state.trimStart;
            }

            syncAspectRatioChrome();
            updateTimelineUI();
            updateTimeDisplay();
            applyVideoAdjustments();
            applyImageAdjustments();
            renderOverlays();
            updateLayersListUI();
            syncStudioDataInput();

            isUndoingOrRedoing = false;
            updateHistoryButtonsUI();
        }

        function undo() {
            if (historyIndex > 0) {
                historyIndex--;
                restoreSnapshot(historyStack[historyIndex]);
            }
        }

        function redo() {
            if (historyIndex < historyStack.length - 1) {
                historyIndex++;
                restoreSnapshot(historyStack[historyIndex]);
            }
        }

        function updateHistoryButtonsUI() {
            var canUndo = historyIndex > 0;
            var canRedo = historyIndex < historyStack.length - 1;
            var undoBtns = document.querySelectorAll('#btn-studio-undo, .btn-studio-undo');
            var redoBtns = document.querySelectorAll('#btn-studio-redo, .btn-studio-redo');

            undoBtns.forEach(function (btn) {
                btn.disabled = !canUndo;
                btn.classList.toggle('disabled', !canUndo);
                btn.style.opacity = canUndo ? '1' : '0.35';
                btn.style.cursor = canUndo ? 'pointer' : 'not-allowed';
            });

            redoBtns.forEach(function (btn) {
                btn.disabled = !canRedo;
                btn.classList.toggle('disabled', !canRedo);
                btn.style.opacity = canRedo ? '1' : '0.35';
                btn.style.cursor = canRedo ? 'pointer' : 'not-allowed';
            });
        }

        document.querySelectorAll('#btn-studio-undo, .btn-studio-undo').forEach(function (btn) {
            btn.addEventListener('click', undo);
        });
        document.querySelectorAll('#btn-studio-redo, .btn-studio-redo').forEach(function (btn) {
            btn.addEventListener('click', redo);
        });

        window.addEventListener('keydown', function (e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
                e.preventDefault();
                if (e.shiftKey) {
                    redo();
                } else {
                    undo();
                }
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
                e.preventDefault();
                redo();
            }
        });

        // ==========================================
        // DUAL-HANDLE DRAGGING INTERACTION ENGINE
        // ==========================================
        function attachTimelineInteractions(trackEl, handleLeftEl, handleRightEl, rangeEl, sourceName) {
            if (!trackEl) return;
            var currentDrag = null;
            var dragStartX = 0;
            var dragStartVal = 0;
            var dragEndVal = 0;

            if (handleLeftEl) {
                handleLeftEl.addEventListener('mousedown', function (e) {
                    e.stopPropagation();
                    currentDrag = 'left';
                    handleLeftEl.classList.add('dragging');
                    document.body.style.cursor = 'ew-resize';
                });
                handleLeftEl.addEventListener('touchstart', function (e) {
                    e.stopPropagation();
                    currentDrag = 'left';
                    handleLeftEl.classList.add('dragging');
                }, { passive: true });
            }

            if (handleRightEl) {
                handleRightEl.addEventListener('mousedown', function (e) {
                    e.stopPropagation();
                    currentDrag = 'right';
                    handleRightEl.classList.add('dragging');
                    document.body.style.cursor = 'ew-resize';
                });
                handleRightEl.addEventListener('touchstart', function (e) {
                    e.stopPropagation();
                    currentDrag = 'right';
                    handleRightEl.classList.add('dragging');
                }, { passive: true });
            }

            if (rangeEl) {
                rangeEl.addEventListener('mousedown', function (e) {
                    if (e.target.closest('.card-trim-bracket') || e.target.closest('.timeline-handle')) return;
                    e.stopPropagation();
                    currentDrag = 'range';
                    dragStartX = e.clientX;
                    dragStartVal = state.trimStart;
                    dragEndVal = state.trimEnd;
                    document.body.style.cursor = 'grabbing';
                });
            }

            trackEl.addEventListener('click', function (e) {
                if (e.target.closest('.card-trim-bracket') || e.target.closest('.timeline-handle') || e.target.closest('.card-active-clip') || e.target.closest('.timeline-active-range')) return;
                if (state.mediaType !== 'video' || state.duration <= 0) return;
                var rect = trackEl.getBoundingClientRect();
                var pct = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
                var targetTime = pct * state.duration;
                if (stageVideo) {
                    stageVideo.currentTime = targetTime;
                    updatePlayheadPosition();
                    updateTimeDisplay();
                }
            });

            function handleMove(clientX) {
                if (!currentDrag || state.mediaType !== 'video' || state.duration <= 0) return;
                var rect = trackEl.getBoundingClientRect();
                var pct = Math.max(0, Math.min(1, (clientX - rect.left) / rect.width));
                var newTime = Math.round((pct * state.duration) * 10) / 10;

                if (currentDrag === 'left') {
                    if (newTime < state.trimEnd - 0.2) {
                        state.trimStart = Math.max(0, newTime);
                        if (stageVideo) stageVideo.currentTime = state.trimStart;
                    }
                } else if (currentDrag === 'right') {
                    if (newTime > state.trimStart + 0.2) {
                        state.trimEnd = Math.min(state.duration, newTime);
                        if (stageVideo) stageVideo.currentTime = state.trimEnd;
                    }
                } else if (currentDrag === 'range') {
                    var deltaX = clientX - dragStartX;
                    var deltaPct = deltaX / rect.width;
                    var deltaTime = deltaPct * state.duration;
                    var clipLen = dragEndVal - dragStartVal;
                    var newStart = Math.max(0, Math.min(state.duration - clipLen, dragStartVal + deltaTime));
                    var newEnd = newStart + clipLen;
                    state.trimStart = Math.round(newStart * 10) / 10;
                    state.trimEnd = Math.round(newEnd * 10) / 10;
                    if (stageVideo) stageVideo.currentTime = state.trimStart;
                }

                updateTimelineUI();
                updateTimeDisplay();
            }

            document.addEventListener('mousemove', function (e) {
                if (currentDrag) handleMove(e.clientX);
            });

            document.addEventListener('touchmove', function (e) {
                if (currentDrag && e.touches.length > 0) handleMove(e.touches[0].clientX);
            }, { passive: true });

            function handleUp() {
                if (currentDrag) {
                    if (handleLeftEl) handleLeftEl.classList.remove('dragging');
                    if (handleRightEl) handleRightEl.classList.remove('dragging');
                    document.body.style.cursor = '';
                    currentDrag = null;
                    syncStudioDataInput();
                    captureSnapshot(sourceName || 'trim');
                }
            }

            document.addEventListener('mouseup', handleUp);
            document.addEventListener('touchend', handleUp);
        }

        // Attach to Card Timeline Dock (Right-Side Panel)
        attachTimelineInteractions(cardTimelineTrack, cardHandleLeft, cardHandleRight, cardActiveClip, 'card_timeline');

        // Attach to Bottom Timeline Track (Under Video Stage)
        attachTimelineInteractions(timelineTrack, timelineHandleLeft, timelineHandleRight, timelineActiveRange, 'bottom_timeline');

        // ==========================================
        // HORIZONTAL SCRUBBING ON INPUT BOXES
        // ==========================================
        function attachInputScrubbing(inputEl, targetKey) {
            if (!inputEl) return;
            var wrapEl = inputEl.closest('.trim-scrub-input-wrap') || inputEl;
            var isDragging = false;
            var startX = 0;
            var initialVal = 0;
            var hasMoved = false;

            function onStart(clientX) {
                isDragging = true;
                hasMoved = false;
                startX = clientX;
                initialVal = targetKey === 'start' ? state.trimStart : state.trimEnd;
            }

            wrapEl.addEventListener('mousedown', function (e) {
                if (e.button !== 0) return;
                onStart(e.clientX);
            });

            wrapEl.addEventListener('touchstart', function (e) {
                if (e.touches && e.touches.length > 0) {
                    onStart(e.touches[0].clientX);
                }
            }, { passive: true });

            function onMove(clientX, e) {
                if (!isDragging || state.mediaType !== 'video' || state.duration <= 0) return;
                var diffX = clientX - startX;
                if (Math.abs(diffX) > 2) {
                    hasMoved = true;
                    if (e && e.cancelable) e.preventDefault();
                    wrapEl.classList.add('scrubbing');
                    document.body.style.cursor = 'ew-resize';
                    // 6px drag per 0.1s gives intuitive and smooth editing
                    var deltaSec = (diffX / 6) * 0.1;
                    if (targetKey === 'start') {
                        var newStart = Math.max(0, Math.min(state.trimEnd - 0.2, initialVal + deltaSec));
                        state.trimStart = Math.round(newStart * 10) / 10;
                        if (stageVideo) stageVideo.currentTime = state.trimStart;
                    } else {
                        var newEnd = Math.max(state.trimStart + 0.2, Math.min(state.duration, initialVal + deltaSec));
                        state.trimEnd = Math.round(newEnd * 10) / 10;
                        if (stageVideo) stageVideo.currentTime = state.trimEnd;
                    }
                    updateTimelineUI();
                    updateTimeDisplay();
                }
            }

            document.addEventListener('mousemove', function (e) {
                if (isDragging) onMove(e.clientX, e);
            });

            document.addEventListener('touchmove', function (e) {
                if (isDragging && e.touches && e.touches.length > 0) {
                    onMove(e.touches[0].clientX, e);
                }
            }, { passive: false });

            function onEnd() {
                if (isDragging) {
                    isDragging = false;
                    wrapEl.classList.remove('scrubbing');
                    document.body.style.cursor = '';
                    if (hasMoved) {
                        inputEl.blur();
                        syncStudioDataInput();
                        captureSnapshot('trim_scrub');
                    }
                }
            }

            document.addEventListener('mouseup', onEnd);
            document.addEventListener('touchend', onEnd);
        }

        attachInputScrubbing(tabInputStartTime, 'start');
        attachInputScrubbing(tabInputEndTime, 'end');

        // Mark In / Mark Out Action Buttons
        if (btnMarkIn) {
            btnMarkIn.addEventListener('click', function () {
                if (!stageVideo || state.mediaType !== 'video') return;
                var cur = Math.round(stageVideo.currentTime * 10) / 10;
                if (cur < state.trimEnd) {
                    state.trimStart = cur;
                    updateTimelineUI();
                    updateTimeDisplay();
                    syncStudioDataInput();
                    captureSnapshot('mark_in');
                }
            });
        }

        if (btnMarkOut) {
            btnMarkOut.addEventListener('click', function () {
                if (!stageVideo || state.mediaType !== 'video') return;
                var cur = Math.round(stageVideo.currentTime * 10) / 10;
                if (cur > state.trimStart) {
                    state.trimEnd = cur;
                    updateTimelineUI();
                    updateTimeDisplay();
                    syncStudioDataInput();
                    captureSnapshot('mark_out');
                }
            });
        }

        if (tabBtnSetStartCurr) {
            tabBtnSetStartCurr.addEventListener('click', function () {
                if (btnMarkIn) btnMarkIn.click();
            });
        }

        if (tabBtnSetEndCurr) {
            tabBtnSetEndCurr.addEventListener('click', function () {
                if (btnMarkOut) btnMarkOut.click();
            });
        }

        function resetClipFull() {
            if (state.mediaType !== 'video') return;
            state.trimStart = 0;
            state.trimEnd = state.duration;
            if (stageVideo) stageVideo.currentTime = 0;
            updateTimelineUI();
            updateTimeDisplay();
            syncStudioDataInput();
            captureSnapshot('reset_clip');
        }

        if (btnResetClip) btnResetClip.addEventListener('click', resetClipFull);
        if (tabBtnResetTrim) tabBtnResetTrim.addEventListener('click', resetClipFull);

        // Nudge Buttons (-1s, -0.1s, +0.1s, +1s)
        function nudgeTime(target, delta) {
            if (state.mediaType !== 'video' || state.duration <= 0) return;
            if (target === 'start') {
                var newStart = Math.max(0, Math.min(state.trimEnd - 0.2, state.trimStart + delta));
                state.trimStart = Math.round(newStart * 10) / 10;
                if (stageVideo) stageVideo.currentTime = state.trimStart;
            } else if (target === 'end') {
                var newEnd = Math.max(state.trimStart + 0.2, Math.min(state.duration, state.trimEnd + delta));
                state.trimEnd = Math.round(newEnd * 10) / 10;
                if (stageVideo) stageVideo.currentTime = state.trimEnd;
            }
            updateTimelineUI();
            updateTimeDisplay();
            syncStudioDataInput();
            captureSnapshot('nudge_' + target);
        }

        if (nudgeStartMinus1) nudgeStartMinus1.addEventListener('click', function () { nudgeTime('start', -1.0); });
        if (nudgeStartMinus01) nudgeStartMinus01.addEventListener('click', function () { nudgeTime('start', -0.1); });
        if (nudgeStartPlus01) nudgeStartPlus01.addEventListener('click', function () { nudgeTime('start', +0.1); });
        if (nudgeStartPlus1) nudgeStartPlus1.addEventListener('click', function () { nudgeTime('start', +1.0); });

        if (nudgeEndMinus1) nudgeEndMinus1.addEventListener('click', function () { nudgeTime('end', -1.0); });
        if (nudgeEndMinus01) nudgeEndMinus01.addEventListener('click', function () { nudgeTime('end', -0.1); });
        if (nudgeEndPlus01) nudgeEndPlus01.addEventListener('click', function () { nudgeTime('end', +0.1); });
        if (nudgeEndPlus1) nudgeEndPlus1.addEventListener('click', function () { nudgeTime('end', +1.0); });

        if (tabInputStartTime) {
            tabInputStartTime.addEventListener('change', function () {
                var val = parseTimeInput(this.value);
                state.trimStart = Math.max(0, Math.min(state.trimEnd - 0.2, val));
                if (stageVideo) stageVideo.currentTime = state.trimStart;
                updateTimelineUI();
                updateTimeDisplay();
                syncStudioDataInput();
                captureSnapshot('input_start');
            });
        }

        if (tabInputEndTime) {
            tabInputEndTime.addEventListener('change', function () {
                var val = parseTimeInput(this.value);
                state.trimEnd = Math.max(state.trimStart + 0.2, Math.min(state.duration, val));
                if (stageVideo) stageVideo.currentTime = state.trimEnd;
                updateTimelineUI();
                updateTimeDisplay();
                syncStudioDataInput();
                captureSnapshot('input_end');
            });
        }

        // Quick Trim Presets (5s, 10s, 15s, Full)
        document.querySelectorAll('.btn-trim-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (state.mediaType !== 'video' || state.duration <= 0) return;
                var preset = btn.getAttribute('data-preset');
                if (preset === '5') {
                    state.trimStart = 0;
                    state.trimEnd = Math.min(state.duration, 5);
                } else if (preset === '10') {
                    state.trimStart = 0;
                    state.trimEnd = Math.min(state.duration, 10);
                } else if (preset === '15') {
                    state.trimStart = 0;
                    state.trimEnd = Math.min(state.duration, 15);
                } else if (preset === 'all') {
                    state.trimStart = 0;
                    state.trimEnd = state.duration;
                }
                if (stageVideo) stageVideo.currentTime = state.trimStart;
                updateTimelineUI();
                updateTimeDisplay();
                syncStudioDataInput();
                captureSnapshot('preset_' + preset);
            });
        });

        // Stage Controls: Aspect Ratio & Fit Modes
        if (selectAspectRatio) {
            selectAspectRatio.addEventListener('change', function () {
                state.aspectRatio = selectAspectRatio.value;
                syncAspectRatioChrome();
                if (state.mediaType === 'image') applyImageAdjustments();
                else syncStudioDataInput();
                captureSnapshot('aspect_' + state.aspectRatio);
            });
        }

        if (btnToggleFit) {
            btnToggleFit.addEventListener('click', function () {
                state.fitMode = (state.fitMode === 'contain') ? 'cover' : 'contain';
                syncAspectRatioChrome();
                applyVideoAdjustments();
                applyImageAdjustments();
                captureSnapshot('fit_' + state.fitMode);
            });
        }

        if (btnToggleTheater && studioGrid) {
            btnToggleTheater.addEventListener('click', function () {
                studioGrid.classList.toggle('theater-mode');
                btnToggleTheater.classList.toggle('active');
            });
        }

        if (btnToggleFullscreen && stageViewport) {
            btnToggleFullscreen.addEventListener('click', function () {
                if (!document.fullscreenElement) {
                    stageViewport.requestFullscreen().catch(function () {});
                } else {
                    document.exitFullscreen().catch(function () {});
                }
            });
        }

        // Tab Switching
        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetTab = btn.getAttribute('data-tab');
                tabButtons.forEach(function (b) { b.classList.remove('active'); });
                tabContents.forEach(function (c) { c.classList.remove('active'); });

                btn.classList.add('active');
                var panel = document.getElementById('tab-' + targetTab);
                if (panel) panel.classList.add('active');
                updateInTabRemoveButtons();
            });
        });

        // ==========================================
        // IMAGE EDITING SUITE (CROP, ROTATE, FLIP, ZOOM)
        // ==========================================
        function applyImageAdjustments() {
            if (state.mediaType !== 'image' || !stageImage) return;

            var adj = state.imageAdjust;
            adj.rotation = normalizeRotation(adj.rotation || 0);
            stageImage.style.transformOrigin = 'center center';
            stageImage.style.transform = imageAdjustTransform(adj, stageAspectNumber(state.aspectRatio), state.fitMode);
            stageImage.style.objectFit = state.fitMode === 'cover' ? 'cover' : 'contain';
            stageImage.classList.toggle('fit-cover', state.fitMode === 'cover');
            stageImage.style.filter = mediaFilterCss(state.videoAdjust);

            if (rotateAngleVal) rotateAngleVal.textContent = (adj.rotation || 0) + '°';
            if (imagePropRotation) imagePropRotation.value = adj.rotation || 0;

            if (zoomLevelVal) zoomLevelVal.textContent = (adj.zoom || 100) + '%';
            if (imagePropZoom) imagePropZoom.value = adj.zoom || 100;

            if (btnFlipH) btnFlipH.classList.toggle('active', !!adj.flipH);
            if (btnFlipV) btnFlipV.classList.toggle('active', !!adj.flipV);
            var quickFlipH = document.getElementById('btn-quick-flip-h');
            var quickFlipV = document.getElementById('btn-quick-flip-v');
            if (quickFlipH) quickFlipH.classList.toggle('active', !!adj.flipH);
            if (quickFlipV) quickFlipV.classList.toggle('active', !!adj.flipV);
            var angleVal = document.getElementById('trim-angle-val');
            if (angleVal) angleVal.textContent = (adj.rotation || 0) + '°';

            if (imgDimensionsBadge) {
                if (adj.cropped && adj.cropWidth && adj.cropHeight) {
                    imgDimensionsBadge.textContent = adj.cropWidth + ' × ' + adj.cropHeight + ' px';
                } else if (stageImage.naturalWidth && stageImage.naturalHeight) {
                    imgDimensionsBadge.textContent = stageImage.naturalWidth + ' × ' + stageImage.naturalHeight + ' px';
                } else {
                    imgDimensionsBadge.textContent = 'Auto';
                }
            }

            if (cropStatusBadge) {
                if (adj.cropped && adj.cropWidth && adj.cropHeight) {
                    cropStatusBadge.className = 'badge-status cropped';
                    cropStatusBadge.textContent = 'Cropped: ' + adj.cropWidth + ' × ' + adj.cropHeight;
                    if (btnResetCrop) btnResetCrop.style.display = 'block';
                } else {
                    cropStatusBadge.className = 'badge-status';
                    cropStatusBadge.textContent = 'Full Original';
                    if (btnResetCrop) btnResetCrop.style.display = 'none';
                }
            }

            var cropBanner = document.getElementById('active-crop-banner');
            var cropInfo = document.getElementById('active-crop-info-text');
            var cropModeBtn = document.getElementById('btn-mode-crop');
            if (adj.cropped && adj.cropWidth && adj.cropHeight) {
                if (cropBanner) cropBanner.style.display = 'flex';
                if (cropInfo) {
                    cropInfo.textContent = 'Crop Active: ' + ((state.crop && state.crop.aspectRatioLabel) || 'Custom')
                        + ' (' + adj.cropWidth + ' × ' + adj.cropHeight + ' px)';
                }
                if (cropModeBtn) cropModeBtn.classList.add('active');
            } else {
                if (cropBanner) cropBanner.style.display = 'none';
                if (cropModeBtn) cropModeBtn.classList.remove('active');
            }

            syncStudioDataInput();
        }

        function commitImageEdit(action) {
            applyImageAdjustments();
            captureSnapshot(action || 'image_edit');
        }

        if (btnRotateLeft90) {
            btnRotateLeft90.addEventListener('click', function () {
                state.imageAdjust.rotation = normalizeRotation((state.imageAdjust.rotation || 0) - 90);
                commitImageEdit('image_rotate');
            });
        }

        if (btnRotateRight90) {
            btnRotateRight90.addEventListener('click', function () {
                state.imageAdjust.rotation = normalizeRotation((state.imageAdjust.rotation || 0) + 90);
                commitImageEdit('image_rotate');
            });
        }

        if (imagePropRotation) {
            imagePropRotation.addEventListener('input', function () {
                state.imageAdjust.rotation = parseInt(this.value, 10) || 0;
                applyImageAdjustments();
            });
            imagePropRotation.addEventListener('change', function () {
                captureSnapshot('image_rotate');
            });
        }

        if (btnFlipH) {
            btnFlipH.addEventListener('click', function () {
                state.imageAdjust.flipH = !state.imageAdjust.flipH;
                commitImageEdit('image_flip_h');
            });
        }

        if (btnFlipV) {
            btnFlipV.addEventListener('click', function () {
                state.imageAdjust.flipV = !state.imageAdjust.flipV;
                commitImageEdit('image_flip_v');
            });
        }

        if (btnZoomIn) {
            btnZoomIn.addEventListener('click', function () {
                state.imageAdjust.zoom = Math.min(300, (state.imageAdjust.zoom || 100) + 10);
                commitImageEdit('image_zoom');
            });
        }

        if (btnZoomOut) {
            btnZoomOut.addEventListener('click', function () {
                state.imageAdjust.zoom = Math.max(50, (state.imageAdjust.zoom || 100) - 10);
                commitImageEdit('image_zoom');
            });
        }

        if (imagePropZoom) {
            imagePropZoom.addEventListener('input', function () {
                state.imageAdjust.zoom = parseInt(this.value, 10) || 100;
                applyImageAdjustments();
            });
            imagePropZoom.addEventListener('change', function () {
                captureSnapshot('image_zoom');
            });
        }

        if (btnResetZoom) {
            btnResetZoom.addEventListener('click', function () {
                state.imageAdjust.zoom = 100;
                commitImageEdit('image_zoom_reset');
            });
        }

        if (btnResetAllImageAdjust) {
            btnResetAllImageAdjust.addEventListener('click', function () {
                state.imageAdjust.rotation = 0;
                state.imageAdjust.flipH = false;
                state.imageAdjust.flipV = false;
                state.imageAdjust.zoom = 100;
                revertCrop();
                commitImageEdit('image_reset');
            });
        }

        // ==========================================
        // UNIVERSAL INTERACTIVE CROPPER (VIDEO & IMAGE)
        // ==========================================
        var isDraggingCropBox = false;
        var activeCropHandle = null;
        var cropDragStartX = 0;
        var cropDragStartY = 0;
        var initialCropBox = { x: 5, y: 5, w: 90, h: 90 };

        function updateCropOverlayBoxUI() {
            if (!cropOverlayBox) return;
            cropOverlayBox.style.display = 'block';
            cropOverlayBox.style.left = cropBoxState.x + '%';
            cropOverlayBox.style.top = cropBoxState.y + '%';
            cropOverlayBox.style.width = cropBoxState.width + '%';
            cropOverlayBox.style.height = cropBoxState.height + '%';

            // Calculate pixel dimensions
            var vW = (cropperVideoSource && cropperVideoSource.videoWidth) ? cropperVideoSource.videoWidth : 1920;
            var vH = (cropperVideoSource && cropperVideoSource.videoHeight) ? cropperVideoSource.videoHeight : 1080;
            var pxW = Math.round((cropBoxState.width / 100) * vW);
            var pxH = Math.round((cropBoxState.height / 100) * vH);

            if (cropperSelectionBadge) {
                cropperSelectionBadge.textContent = pxW + ' × ' + pxH + ' px';
            }
            if (cropperRatioBadge) {
                cropperRatioBadge.textContent = '(' + (currentCropRatioLabel || 'Freeform') + ')';
            }
        }

        function syncCropRatioButtonsUI() {
            document.querySelectorAll('.crop-aspect-btn').forEach(function (btn) {
                var btnRatio = parseFloat(btn.getAttribute('data-ratio'));
                var isMatch = isNaN(currentCropRatio) ? isNaN(btnRatio) : Math.abs(btnRatio - currentCropRatio) < 0.05;
                btn.classList.toggle('active', isMatch);
            });
        }

        function openCropperModal() {
            if (!cropModal) return;
            if (state.mediaType === 'none' || !state.mediaUrl) {
                alert('Please upload or select a media file first.');
                return;
            }

            cropModal.style.display = 'flex';

            if (state.mediaType === 'video') {
                if (cropperImageWrapper) cropperImageWrapper.style.display = 'none';
                if (cropperVideoContainer) cropperVideoContainer.style.display = 'flex';
                if (cropVideoScrubberBar) cropVideoScrubberBar.style.display = 'flex';

                if (cropModalTitle) cropModalTitle.textContent = 'Interactive Video Cropper';
                if (cropModalSub) cropModalSub.textContent = 'Drag the crop frame or handles to frame your video. Use presets for standard display ratios.';

                if (cropperVideoSource) {
                    cropperVideoSource.src = state.mediaUrl;
                    var initTime = (stageVideo && stageVideo.currentTime) ? stageVideo.currentTime : (state.trimStart || 0);
                    cropperVideoSource.currentTime = initTime;
                    cropperVideoSource.pause();
                    if (btnCropVideoPlay) btnCropVideoPlay.textContent = '▶ Play';

                    if (cropVideoSeekSlider) {
                        cropVideoSeekSlider.max = state.duration > 0 ? state.duration : 10;
                        cropVideoSeekSlider.value = initTime;
                    }
                    if (cropVideoTimeTxt) {
                        cropVideoTimeTxt.textContent = formatTime(initTime) + ' / ' + formatTime(state.duration);
                    }
                }

                // Initialize or restore crop box state
                if (state.crop && state.crop.active) {
                    cropBoxState.x = state.crop.x !== undefined ? state.crop.x : 5;
                    cropBoxState.y = state.crop.y !== undefined ? state.crop.y : 5;
                    cropBoxState.width = state.crop.width || 90;
                    cropBoxState.height = state.crop.height || 90;
                    currentCropRatio = state.crop.aspectRatio || NaN;
                    currentCropRatioLabel = state.crop.aspectRatioLabel || 'Freeform';
                } else {
                    cropBoxState = { x: 5, y: 5, width: 90, height: 90 };
                    currentCropRatio = NaN;
                    currentCropRatioLabel = 'Freeform';
                }

                updateCropOverlayBoxUI();
                syncCropRatioButtonsUI();
            } else {
                // Image Cropper
                if (cropperVideoContainer) cropperVideoContainer.style.display = 'none';
                if (cropVideoScrubberBar) cropVideoScrubberBar.style.display = 'none';
                if (cropperImageWrapper) cropperImageWrapper.style.display = 'flex';

                if (cropModalTitle) cropModalTitle.textContent = 'Interactive Image Cropper';
                if (cropModalSub) cropModalSub.textContent = 'Drag selection handles or pick an aspect ratio preset to crop your image.';

                if (!originalMediaSrc) originalMediaSrc = state.mediaUrl;
                var currentSrc = (state.imageAdjust.cropped && state.imageAdjust.croppedData)
                    ? state.imageAdjust.croppedData
                    : (stageImage && stageImage.src ? stageImage.src : state.mediaUrl);

                if (cropperImageSource) cropperImageSource.src = currentSrc;

                if (cropperInstance) {
                    cropperInstance.destroy();
                    cropperInstance = null;
                }

                if (typeof Cropper !== 'undefined' && cropperImageSource) {
                    currentCropRatioLabel = (state.crop && state.crop.active && state.crop.aspectRatioLabel)
                        ? state.crop.aspectRatioLabel
                        : 'Freeform';
                    var savedRatio = canvasRatioFromLabel(currentCropRatioLabel);
                    if (savedRatio === '16:9') currentCropRatio = 16 / 9;
                    else if (savedRatio === '9:16') currentCropRatio = 9 / 16;
                    else if (savedRatio === '1:1') currentCropRatio = 1;
                    else if (savedRatio === '4:3') currentCropRatio = 4 / 3;
                    else {
                        currentCropRatio = NaN;
                        currentCropRatioLabel = 'Freeform';
                    }
                    syncCropRatioButtonsUI();
                    if (cropperRatioBadge) cropperRatioBadge.textContent = '(' + currentCropRatioLabel + ')';

                    setTimeout(function () {
                        if (!cropperInstance && cropModal.style.display === 'flex') {
                            cropperInstance = new Cropper(cropperImageSource, {
                                viewMode: 1,
                                dragMode: 'crop',
                                aspectRatio: isNaN(currentCropRatio) ? NaN : currentCropRatio,
                                autoCropArea: 0.9,
                                restore: false,
                                guides: true,
                                center: true,
                                highlight: false,
                                cropBoxMovable: true,
                                cropBoxResizable: true,
                                ready: function () {
                                    if (cropperInstance && !isNaN(currentCropRatio)) {
                                        cropperInstance.setAspectRatio(currentCropRatio);
                                    }
                                },
                                crop: function (event) {
                                    if (cropperSelectionBadge) {
                                        cropperSelectionBadge.textContent = Math.round(event.detail.width) + ' × ' + Math.round(event.detail.height) + ' px';
                                    }
                                    if (cropperRatioBadge) {
                                        cropperRatioBadge.textContent = '(' + (currentCropRatioLabel || 'Freeform') + ')';
                                    }
                                }
                            });
                        }
                    }, 100);
                }
            }
        }

        function closeCropperModal() {
            if (cropModal) cropModal.style.display = 'none';
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }
            if (cropperVideoSource) {
                cropperVideoSource.pause();
            }
        }

        function applyCrop() {
            if (state.mediaType === 'video') {
                state.crop = {
                    active: true,
                    x: cropBoxState.x,
                    y: cropBoxState.y,
                    width: cropBoxState.width,
                    height: cropBoxState.height,
                    aspectRatio: currentCropRatio,
                    aspectRatioLabel: currentCropRatioLabel
                };

                // Sync canvas aspect ratio if a landscape, portrait, square, or 4:3 preset was used.
                var mappedRatio = canvasRatioFromLabel(currentCropRatioLabel);
                if (mappedRatio) state.aspectRatio = mappedRatio;
                syncAspectRatioChrome();

                closeCropperModal();
                applyVideoAdjustments();
                captureSnapshot('video_crop');
            } else {
                if (cropperInstance) {
                    var croppedCanvas = cropperInstance.getCroppedCanvas({
                        imageSmoothingQuality: 'high'
                    });

                    if (!croppedCanvas) {
                        alert('Could not generate crop. Please try adjusting your crop selection.');
                        return;
                    }

                    var croppedDataUrl = croppedCanvas.toDataURL('image/png');
                    state.imageAdjust.cropped = true;
                    state.imageAdjust.croppedData = croppedDataUrl;
                    state.imageAdjust.cropWidth = croppedCanvas.width;
                    state.imageAdjust.cropHeight = croppedCanvas.height;
                    state.crop = {
                        active: true,
                        x: 0,
                        y: 0,
                        width: croppedCanvas.width,
                        height: croppedCanvas.height,
                        aspectRatio: isNaN(currentCropRatio) ? null : currentCropRatio,
                        aspectRatioLabel: currentCropRatioLabel
                    };

                    var imageMappedRatio = canvasRatioFromLabel(currentCropRatioLabel);
                    if (imageMappedRatio) state.aspectRatio = imageMappedRatio;
                    syncAspectRatioChrome();

                    if (stageImage) stageImage.src = croppedDataUrl;
                    if (inputCompositeImage) inputCompositeImage.value = croppedDataUrl;
                }

                closeCropperModal();
                commitImageEdit('image_crop');
            }
        }

        function revertCrop() {
            state.crop = {
                active: false,
                x: 0,
                y: 0,
                width: 100,
                height: 100,
                aspectRatio: null,
                aspectRatioLabel: 'Freeform'
            };

            if (state.mediaType === 'image') {
                state.imageAdjust.cropped = false;
                state.imageAdjust.croppedData = null;
                state.imageAdjust.cropWidth = null;
                state.imageAdjust.cropHeight = null;
                var baseSrc = originalMediaSrc || state.mediaUrl;
                if (stageImage && baseSrc) stageImage.src = baseSrc;
                if (inputCompositeImage) inputCompositeImage.value = '';
                applyImageAdjustments();
            } else {
                applyVideoAdjustments();
            }

            if (activeCropBanner) activeCropBanner.style.display = 'none';
            if (btnModeCrop) btnModeCrop.classList.remove('active');
            syncStudioDataInput();
        }

        if (btnOpenCropper) btnOpenCropper.addEventListener('click', openCropperModal);
        if (btnCloseCropperModal) btnCloseCropperModal.addEventListener('click', closeCropperModal);
        if (btnCancelCropperModal) btnCancelCropperModal.addEventListener('click', closeCropperModal);
        if (btnApplyCropConfirm) btnApplyCropConfirm.addEventListener('click', applyCrop);
        if (btnResetCrop) btnResetCrop.addEventListener('click', revertCrop);
        if (btnRevertCropTransform) btnRevertCropTransform.addEventListener('click', revertCrop);

        // Aspect Ratio buttons in Cropper
        document.querySelectorAll('.crop-aspect-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.crop-aspect-btn').forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');

                var ratio = parseFloat(btn.getAttribute('data-ratio'));
                currentCropRatio = ratio;
                currentCropRatioLabel = btn.textContent.trim();

                if (state.mediaType === 'image' && cropperInstance) {
                    cropperInstance.setAspectRatio(isNaN(ratio) ? NaN : ratio);
                } else if (state.mediaType === 'video') {
                    if (!isNaN(ratio)) {
                        var cW = cropperVideoContainer ? cropperVideoContainer.offsetWidth : 800;
                        var cH = cropperVideoContainer ? cropperVideoContainer.offsetHeight : 450;
                        var contAspect = cW / (cH || 1);

                        var newW = 85;
                        var newH = (newW / ratio) * contAspect;
                        if (newH > 85) {
                            newH = 85;
                            newW = (newH * ratio) / contAspect;
                        }
                        cropBoxState.width = Math.min(95, Math.max(15, Math.round(newW)));
                        cropBoxState.height = Math.min(95, Math.max(15, Math.round(newH)));
                        cropBoxState.x = Math.round((100 - cropBoxState.width) / 2);
                        cropBoxState.y = Math.round((100 - cropBoxState.height) / 2);
                    }
                    updateCropOverlayBoxUI();
                }
            });
        });

        // Cropper toolbar helpers
        if (cropperZoomInBtn) {
            cropperZoomInBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperInstance && cropperInstance.zoom(0.1);
                } else {
                    cropBoxState.width = Math.max(15, cropBoxState.width - 5);
                    cropBoxState.height = Math.max(15, cropBoxState.height - 5);
                    updateCropOverlayBoxUI();
                }
            });
        }
        if (cropperZoomOutBtn) {
            cropperZoomOutBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperInstance && cropperInstance.zoom(-0.1);
                } else {
                    cropBoxState.width = Math.min(100 - cropBoxState.x, cropBoxState.width + 5);
                    cropBoxState.height = Math.min(100 - cropBoxState.y, cropBoxState.height + 5);
                    updateCropOverlayBoxUI();
                }
            });
        }
        if (cropperRotLeftBtn) {
            cropperRotLeftBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperInstance && cropperInstance.rotate(-90);
                } else {
                    state.videoAdjust.rotation = ((state.videoAdjust.rotation || 0) - 90 + 360) % 360;
                    applyVideoAdjustments();
                }
            });
        }
        if (cropperRotRightBtn) {
            cropperRotRightBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperInstance && cropperInstance.rotate(90);
                } else {
                    state.videoAdjust.rotation = ((state.videoAdjust.rotation || 0) + 90) % 360;
                    applyVideoAdjustments();
                }
            });
        }
        if (cropperFlipHBtn) {
            cropperFlipHBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperFlipH = !cropperFlipH;
                    cropperInstance && cropperInstance.scaleX(cropperFlipH ? -1 : 1);
                } else {
                    state.videoAdjust.flipH = !state.videoAdjust.flipH;
                    applyVideoAdjustments();
                }
            });
        }
        if (cropperFlipVBtn) {
            cropperFlipVBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperFlipV = !cropperFlipV;
                    cropperInstance && cropperInstance.scaleY(cropperFlipV ? -1 : 1);
                } else {
                    state.videoAdjust.flipV = !state.videoAdjust.flipV;
                    applyVideoAdjustments();
                }
            });
        }
        if (cropperResetBtn) {
            cropperResetBtn.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    cropperFlipH = false;
                    cropperFlipV = false;
                    cropperInstance && cropperInstance.reset();
                } else {
                    cropBoxState = { x: 5, y: 5, width: 90, height: 90 };
                    currentCropRatio = NaN;
                    currentCropRatioLabel = 'Freeform';
                    updateCropOverlayBoxUI();
                    syncCropRatioButtonsUI();
                }
            });
        }

        // Video Crop Playback Scrubber Handlers
        if (btnCropVideoPlay && cropperVideoSource) {
            btnCropVideoPlay.addEventListener('click', function () {
                if (cropperVideoSource.paused) {
                    cropperVideoSource.play().catch(function () {});
                    btnCropVideoPlay.textContent = '⏸ Pause';
                } else {
                    cropperVideoSource.pause();
                    btnCropVideoPlay.textContent = '▶ Play';
                }
            });
        }

        if (cropperVideoSource) {
            cropperVideoSource.addEventListener('timeupdate', function () {
                if (cropVideoSeekSlider) {
                    cropVideoSeekSlider.value = cropperVideoSource.currentTime;
                }
                if (cropVideoTimeTxt) {
                    cropVideoTimeTxt.textContent = formatTime(cropperVideoSource.currentTime) + ' / ' + formatTime(state.duration || cropperVideoSource.duration);
                }
            });
        }

        if (cropVideoSeekSlider && cropperVideoSource) {
            cropVideoSeekSlider.addEventListener('input', function () {
                cropperVideoSource.currentTime = parseFloat(this.value) || 0;
            });
        }

        // Draggable & Resizable Box Logic for Video Crop
        if (cropOverlayBox) {
            cropOverlayBox.addEventListener('mousedown', function (e) {
                e.preventDefault();
                e.stopPropagation();

                var handle = e.target.getAttribute('data-handle');
                if (handle) {
                    activeCropHandle = handle;
                    isDraggingCropBox = false;
                } else {
                    activeCropHandle = null;
                    isDraggingCropBox = true;
                }

                cropDragStartX = e.clientX;
                cropDragStartY = e.clientY;
                initialCropBox = {
                    x: cropBoxState.x,
                    y: cropBoxState.y,
                    w: cropBoxState.width,
                    h: cropBoxState.height
                };
            });
        }

        document.addEventListener('mousemove', function (e) {
            if (!isDraggingCropBox && !activeCropHandle) return;
            if (!cropperVideoContainer) return;

            var containerRect = cropperVideoContainer.getBoundingClientRect();
            if (containerRect.width <= 0 || containerRect.height <= 0) return;

            var deltaX = e.clientX - cropDragStartX;
            var deltaY = e.clientY - cropDragStartY;
            var deltaXPct = (deltaX / containerRect.width) * 100;
            var deltaYPct = (deltaY / containerRect.height) * 100;

            if (isDraggingCropBox) {
                var newX = Math.max(0, Math.min(100 - initialCropBox.w, initialCropBox.x + deltaXPct));
                var newY = Math.max(0, Math.min(100 - initialCropBox.h, initialCropBox.y + deltaYPct));
                cropBoxState.x = Math.round(newX * 10) / 10;
                cropBoxState.y = Math.round(newY * 10) / 10;
                updateCropOverlayBoxUI();
            } else if (activeCropHandle) {
                var curX = initialCropBox.x;
                var curY = initialCropBox.y;
                var curW = initialCropBox.w;
                var curH = initialCropBox.h;

                var minW = 10;
                var minH = 10;

                if (activeCropHandle.indexOf('e') !== -1) {
                    curW = Math.max(minW, Math.min(100 - curX, initialCropBox.w + deltaXPct));
                }
                if (activeCropHandle.indexOf('s') !== -1) {
                    curH = Math.max(minH, Math.min(100 - curY, initialCropBox.h + deltaYPct));
                }
                if (activeCropHandle.indexOf('w') !== -1) {
                    var maxMoveW = initialCropBox.w - minW;
                    var shiftW = Math.min(maxMoveW, Math.max(-initialCropBox.x, deltaXPct));
                    curX = initialCropBox.x + shiftW;
                    curW = initialCropBox.w - shiftW;
                }
                if (activeCropHandle.indexOf('n') !== -1) {
                    var maxMoveH = initialCropBox.h - minH;
                    var shiftH = Math.min(maxMoveH, Math.max(-initialCropBox.y, deltaYPct));
                    curY = initialCropBox.y + shiftH;
                    curH = initialCropBox.h - shiftH;
                }

                if (!isNaN(currentCropRatio) && currentCropRatio > 0) {
                    var contAspect = containerRect.width / containerRect.height;
                    curH = Math.max(minH, (curW / currentCropRatio) * contAspect);
                    if (curY + curH > 100) {
                        curH = 100 - curY;
                        curW = curH * currentCropRatio / contAspect;
                    }
                }

                cropBoxState.x = Math.round(curX * 10) / 10;
                cropBoxState.y = Math.round(curY * 10) / 10;
                cropBoxState.width = Math.round(curW * 10) / 10;
                cropBoxState.height = Math.round(curH * 10) / 10;
                updateCropOverlayBoxUI();
            }
        });

        document.addEventListener('mouseup', function () {
            if (isDraggingCropBox || activeCropHandle) {
                isDraggingCropBox = false;
                activeCropHandle = null;
            }
        });

        // ==========================================
        // VIDEO EDITING & TRIMMING SUITE (IMAGE 4)
        // Transform, Animations, Adjust (Excludes Speed & Time)
        // ==========================================
        function applyVideoAdjustments() {
            if (!stageVideo) return;
            var adj = state.videoAdjust || {};
            var scaleX = adj.flipH ? -1 : 1;
            var scaleY = adj.flipV ? -1 : 1;
            var rot = adj.rotation || 0;

            var crop = state.crop;
            if (state.mediaType === 'video' && crop && crop.active && crop.width > 0 && crop.height > 0 && crop.width <= 100 && crop.height <= 100) {
                var wF = crop.width / 100;
                var hF = crop.height / 100;
                stageVideo.style.width = (100 / wF) + '%';
                stageVideo.style.height = (100 / hF) + '%';
                stageVideo.style.marginLeft = (-crop.x / wF) + '%';
                stageVideo.style.marginTop = (-crop.y / hF) + '%';
                stageVideo.style.maxWidth = 'none';
                stageVideo.style.maxHeight = 'none';
                stageVideo.style.objectFit = 'cover';
                stageVideo.style.transform = 'rotate(' + rot + 'deg) scale(' + scaleX + ', ' + scaleY + ')';
                if (stageViewport) stageViewport.style.overflow = 'hidden';

                if (activeCropBanner) {
                    activeCropBanner.style.display = 'flex';
                    if (activeCropInfoText) {
                        activeCropInfoText.textContent = 'Crop Active: ' + (crop.aspectRatioLabel || 'Custom') + ' (' + Math.round(crop.width) + '% × ' + Math.round(crop.height) + '%)';
                    }
                }
                if (btnModeCrop) btnModeCrop.classList.add('active');
            } else {
                stageVideo.style.width = '100%';
                stageVideo.style.height = '100%';
                stageVideo.style.marginLeft = '0';
                stageVideo.style.marginTop = '0';
                stageVideo.style.maxWidth = 'none';
                stageVideo.style.maxHeight = 'none';
                stageVideo.style.objectFit = state.fitMode === 'cover' ? 'cover' : 'contain';
                stageVideo.style.transform = 'rotate(' + rot + 'deg) scale(' + scaleX + ', ' + scaleY + ')';

                if (state.mediaType !== 'image') {
                    if (activeCropBanner) activeCropBanner.style.display = 'none';
                    if (btnModeCrop) btnModeCrop.classList.remove('active');
                }
            }

            stageVideo.style.filter = mediaFilterCss(adj);

            if (state.mediaType !== 'image') {
                var angleVal = document.getElementById('trim-angle-val');
                if (angleVal) angleVal.textContent = normalizeRotation(rot) + '°';

                var btnQuickFlipH = document.getElementById('btn-quick-flip-h');
                if (btnQuickFlipH) btnQuickFlipH.classList.toggle('active', !!adj.flipH);
                var btnQuickFlipV = document.getElementById('btn-quick-flip-v');
                if (btnQuickFlipV) btnQuickFlipV.classList.toggle('active', !!adj.flipV);
            }

            if (stageImage && state.mediaType === 'image') {
                stageImage.style.filter = stageVideo.style.filter;
            }

            syncStudioDataInput();
        }

        // Trimming Subtabs (Transform | Animations | Adjust)
        var trimSubtabBtns = document.querySelectorAll('.trim-subtab-btn');
        var trimSubpanes = document.querySelectorAll('.trim-subpane');

        trimSubtabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-subtab');
                trimSubtabBtns.forEach(function (b) { b.classList.remove('active'); });
                trimSubpanes.forEach(function (p) { p.style.display = 'none'; p.classList.remove('active'); });

                btn.classList.add('active');
                var pane = document.getElementById('trim-subpane-' + target);
                if (pane) {
                    pane.style.display = 'block';
                    pane.classList.add('active');
                }
            });
        });

        // Trimming Transform Modes (Fill, Fit, Crop)
        var btnModeFill = document.getElementById('btn-mode-fill');
        var btnModeFit = document.getElementById('btn-mode-fit');
        var btnModeCrop = document.getElementById('btn-mode-crop');

        function applyFitMode(mode) {
            state.fitMode = mode === 'cover' ? 'cover' : 'contain';
            syncAspectRatioChrome();
            applyVideoAdjustments();
            applyImageAdjustments();
            captureSnapshot('fit_' + state.fitMode);
        }

        if (btnModeFill) {
            btnModeFill.addEventListener('click', function () {
                applyFitMode('cover');
            });
        }

        if (btnModeFit) {
            btnModeFit.addEventListener('click', function () {
                applyFitMode('contain');
            });
        }

        if (btnModeCrop) {
            btnModeCrop.addEventListener('click', function () {
                openCropperModal();
            });
        }

        // Quick Flip & Rotate (Image 4)
        var btnQuickFlipH = document.getElementById('btn-quick-flip-h');
        var btnQuickFlipV = document.getElementById('btn-quick-flip-v');
        var btnQuickRot90 = document.getElementById('btn-quick-rot-90');
        var btnQuickAngleMinus = document.getElementById('btn-quick-angle-minus');
        var btnQuickAnglePlus = document.getElementById('btn-quick-angle-plus');

        if (btnQuickFlipH) {
            btnQuickFlipH.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    state.imageAdjust.flipH = !state.imageAdjust.flipH;
                    commitImageEdit('image_flip_h');
                } else {
                    state.videoAdjust.flipH = !state.videoAdjust.flipH;
                    applyVideoAdjustments();
                    captureSnapshot('flip_h');
                }
            });
        }

        if (btnQuickFlipV) {
            btnQuickFlipV.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    state.imageAdjust.flipV = !state.imageAdjust.flipV;
                    commitImageEdit('image_flip_v');
                } else {
                    state.videoAdjust.flipV = !state.videoAdjust.flipV;
                    applyVideoAdjustments();
                    captureSnapshot('flip_v');
                }
            });
        }

        if (btnQuickRot90) {
            btnQuickRot90.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    state.imageAdjust.rotation = normalizeRotation((state.imageAdjust.rotation || 0) + 90);
                    commitImageEdit('image_rotate');
                } else {
                    state.videoAdjust.rotation = normalizeRotation((state.videoAdjust.rotation || 0) + 90);
                    applyVideoAdjustments();
                    captureSnapshot('rotate_90');
                }
            });
        }

        if (btnQuickAngleMinus) {
            btnQuickAngleMinus.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    state.imageAdjust.rotation = normalizeRotation((state.imageAdjust.rotation || 0) - 5);
                    commitImageEdit('image_rotate');
                } else {
                    state.videoAdjust.rotation = normalizeRotation((state.videoAdjust.rotation || 0) - 5);
                    applyVideoAdjustments();
                    captureSnapshot('rotate_nudge');
                }
            });
        }

        if (btnQuickAnglePlus) {
            btnQuickAnglePlus.addEventListener('click', function () {
                if (state.mediaType === 'image') {
                    state.imageAdjust.rotation = normalizeRotation((state.imageAdjust.rotation || 0) + 5);
                    commitImageEdit('image_rotate');
                } else {
                    state.videoAdjust.rotation = normalizeRotation((state.videoAdjust.rotation || 0) + 5);
                    applyVideoAdjustments();
                    captureSnapshot('rotate_nudge');
                }
            });
        }

        // Animations Grid (Image 4)
        var animItems = document.querySelectorAll('.btn-anim-item');
        var animDurationSlider = document.getElementById('anim-duration-slider');
        var animDurationReadout = document.getElementById('anim-duration-readout');

        animItems.forEach(function (item) {
            item.addEventListener('click', function () {
                var anim = item.getAttribute('data-anim');
                animItems.forEach(function (i) { i.classList.remove('active'); });
                item.classList.add('active');
                state.videoAnimation = anim;

                var targetMedia = state.mediaType === 'video' ? stageVideo : stageImage;
                if (targetMedia) {
                    targetMedia.classList.remove('anim-fade-in', 'anim-fade-out', 'anim-slide-left', 'anim-slide-right', 'anim-zoom-in', 'anim-zoom-out', 'anim-bounce');
                    targetMedia.style.setProperty('--anim-dur', (state.animationDuration || 1.0) + 's');
                    if (anim !== 'none') {
                        void targetMedia.offsetWidth;
                        targetMedia.classList.add('anim-' + anim);
                    }
                }
                syncStudioDataInput();
            });
        });

        if (animDurationSlider) {
            animDurationSlider.addEventListener('input', function () {
                state.animationDuration = parseFloat(this.value) || 1.0;
                if (animDurationReadout) animDurationReadout.textContent = state.animationDuration.toFixed(1) + 's';
                var targetMedia = state.mediaType === 'video' ? stageVideo : stageImage;
                if (targetMedia) {
                    targetMedia.style.setProperty('--anim-dur', state.animationDuration + 's');
                }
                syncStudioDataInput();
            });
        }

        // Adjust Sliders (Image 4 Adjust)
        var sliderBrightness = document.getElementById('slider-brightness');
        var sliderContrast = document.getElementById('slider-contrast');
        var sliderSaturation = document.getElementById('slider-saturation');
        var sliderBlur = document.getElementById('slider-blur');
        var sliderOpacity = document.getElementById('slider-opacity');
        var btnResetFilters = document.getElementById('btn-reset-filters');

        function bindAdjustSlider(slider, key, unit, readoutId) {
            if (!slider) return;
            slider.addEventListener('input', function () {
                var val = parseFloat(this.value);
                state.videoAdjust[key] = val;
                var readout = document.getElementById(readoutId);
                if (readout) readout.textContent = val + unit;
                applyVideoAdjustments();
            });
        }

        bindAdjustSlider(sliderBrightness, 'brightness', '%', 'val-brightness');
        bindAdjustSlider(sliderContrast, 'contrast', '%', 'val-contrast');
        bindAdjustSlider(sliderSaturation, 'saturation', '%', 'val-saturation');
        bindAdjustSlider(sliderBlur, 'blur', 'px', 'val-blur');
        bindAdjustSlider(sliderOpacity, 'opacity', '%', 'val-opacity');

        if (btnResetFilters) {
            btnResetFilters.addEventListener('click', function () {
                state.videoAdjust.brightness = 100;
                state.videoAdjust.contrast = 100;
                state.videoAdjust.saturation = 100;
                state.videoAdjust.blur = 0;
                state.videoAdjust.opacity = 100;

                if (sliderBrightness) sliderBrightness.value = 100;
                if (sliderContrast) sliderContrast.value = 100;
                if (sliderSaturation) sliderSaturation.value = 100;
                if (sliderBlur) sliderBlur.value = 0;
                if (sliderOpacity) sliderOpacity.value = 100;

                var vb = document.getElementById('val-brightness'); if (vb) vb.textContent = '100%';
                var vc = document.getElementById('val-contrast'); if (vc) vc.textContent = '100%';
                var vs = document.getElementById('val-saturation'); if (vs) vs.textContent = '100%';
                var vbl = document.getElementById('val-blur'); if (vbl) vbl.textContent = '0px';
                var vo = document.getElementById('val-opacity'); if (vo) vo.textContent = '100%';

                applyVideoAdjustments();
            });
        }

        // ==========================================
        // OVERLAYS & LAYERS ENGINE
        // ==========================================
        function renderOverlays() {
            if (!overlaysContainer) return;
            overlaysContainer.innerHTML = '';

            state.layers.forEach(function (layer) {
                if (layer.visible === false) return;

                var isSelected = (state.selectedLayerId === layer.id);

                var box = document.createElement('div');
                box.className = 'stage-layer-box draggable-layer' + (isSelected ? ' selected active-layer' : '');
                box.id = 'dom-' + layer.id;
                box.style.left = (layer.x !== undefined ? layer.x : 50) + '%';
                box.style.top = (layer.y !== undefined ? layer.y : 50) + '%';
                box.style.zIndex = layer.zIndex || 1;

                // Sizing containers appropriately so blue dotted outline matches image exactly
                var stageWidth = stageViewport ? (stageViewport.clientWidth || 600) : 600;

                if (layer.type === 'calories') {
                    var calorieCard = renderCaloriesDOM(layer);
                    calorieCard.style.setProperty('--cal-scale', String(calorieScaleOf(layer) / 100));
                    box.appendChild(calorieCard);
                } else if (layer.type === 'text') {
                    box.classList.add('layer-kind-text');
                    box.style.width = layer.widthPx ? (layer.widthPx + 'px') : 'max-content';
                    box.style.maxWidth = 'none';
                    box.appendChild(renderTextDOM(layer));
                } else if (layer.type === 'logo') {
                    var scalePct = layer.scale || 100;
                    var logoWidth = Math.max(30, Math.min(stageWidth * 0.9, Math.round(120 * (scalePct / 100))));
                    box.style.width = (layer.widthPx || logoWidth) + 'px';
                    box.appendChild(renderImageDOM(layer));
                } else if (layer.type === 'image') {
                    var imgScalePct = layer.scale || 100;
                    var imgWidth = Math.max(40, Math.min(stageWidth * 0.9, Math.round(160 * (imgScalePct / 100))));
                    box.style.width = (layer.widthPx || imgWidth) + 'px';
                    box.appendChild(renderImageDOM(layer));
                }

                // Direct On-Stage Delete Button (MSU Standard red ✕)
                var delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'layer-stage-delete-btn';
                delBtn.title = 'Delete from screen';
                delBtn.innerHTML = '✕';
                delBtn.onclick = function (e) {
                    e.stopPropagation();
                    e.preventDefault();
                    removeLayer(layer.id);
                };
                box.appendChild(delBtn);

                // Corner Resize Handle
                var resizeHandle = document.createElement('div');
                resizeHandle.className = 'layer-resize-handle';
                resizeHandle.title = 'Drag to resize';
                box.appendChild(resizeHandle);

                // Attach robust pointer interactions
                attachLayerInteractions(box, layer, resizeHandle);
                overlaysContainer.appendChild(box);
            });
        }

        function calorieScaleOf(layer) {
            var n = parseInt(layer && layer.scale, 10);
            if (!n) n = 100;
            return Math.max(40, Math.min(180, n));
        }

        function syncCalorieScaleReadout(scale) {
            var slider = document.getElementById('calorie-scale-slider');
            var readout = document.getElementById('calorie-scale-val');
            if (slider) slider.value = String(scale);
            if (readout) readout.textContent = scale + '%';
        }

        function renderCaloriesDOM(layer) {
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
            macros.innerHTML = '<span class="macro-chip">P: ' + (layer.protein || '24g') + '</span>' +
                               '<span class="macro-chip">C: ' + (layer.carbs || '45g') + '</span>' +
                               '<span class="macro-chip">F: ' + (layer.fat || '12g') + '</span>';
            card.appendChild(macros);

            return card;
        }

        function renderTextDOM(layer) {
            var el = document.createElement('div');
            el.className = 'stage-text-element';
            el.textContent = layer.text || 'Text Overlay';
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
            el.style.whiteSpace = 'nowrap';
            if (layer.border) {
                el.style.border = layer.border;
            }
            if (layer.stroke) {
                el.style.textShadow = '2px 2px 0 #000, -2px -2px 0 #000, 2px -2px 0 #000, -2px 2px 0 #000, 0 2px 0 #000, 0 -2px 0 #000, 2px 0 0 #000, -2px 0 0 #000';
            } else {
                el.style.textShadow = '0 3px 10px rgba(0,0,0,0.6)';
            }
            return el;
        }

        function renderImageDOM(layer) {
            var img = document.createElement('img');
            img.src = layer.url || config.defaultLogoUrl || '/images/annapoorna-logo.png';
            img.style.width = '100%';
            img.style.height = 'auto';
            img.style.display = 'block';
            img.style.pointerEvents = 'none';
            img.style.userSelect = 'none';
            img.style.opacity = (layer.opacity !== undefined ? layer.opacity : 100) / 100;
            return img;
        }

        // Pointer Capture Dragging & Resizing (No leaks, No lost focus, Perfect bounding wrap)
        function attachLayerInteractions(box, layer, resizeHandle) {
            var isDragging = false;
            var isResizing = false;
            var startX = 0, startY = 0;
            var origLeft = 50, origTop = 50;
            var origWidth = 120;
            var origScale = 100;

            box.addEventListener('pointerdown', function (e) {
                if (e.target.closest('.layer-stage-delete-btn')) return;
                if (e.target === resizeHandle || e.target.closest('.layer-resize-handle')) return;
                e.stopPropagation();

                selectLayer(layer.id);
                isDragging = true;
                startX = e.clientX;
                startY = e.clientY;
                origLeft = (layer.x !== undefined) ? layer.x : (parseFloat(box.style.left) || 50);
                origTop = (layer.y !== undefined) ? layer.y : (parseFloat(box.style.top) || 50);

                try { box.setPointerCapture(e.pointerId); } catch (err) {}
            });

            resizeHandle.addEventListener('pointerdown', function (e) {
                e.stopPropagation();
                selectLayer(layer.id);
                isResizing = true;
                startX = e.clientX;
                startY = e.clientY;
                origWidth = box.offsetWidth || 190;
                origScale = calorieScaleOf(layer);
                try { resizeHandle.setPointerCapture(e.pointerId); } catch (err) {}
            });

            box.addEventListener('pointermove', function (e) {
                if (!isDragging || !overlaysContainer) return;
                var stageRect = overlaysContainer.getBoundingClientRect();
                if (!stageRect.width || !stageRect.height) return;

                var dx = ((e.clientX - startX) / stageRect.width) * 100;
                var dy = ((e.clientY - startY) / stageRect.height) * 100;

                var newX = Math.max(0, Math.min(100, origLeft + dx));
                var newY = Math.max(0, Math.min(100, origTop + dy));

                layer.x = Math.round(newX);
                layer.y = Math.round(newY);

                box.style.left = layer.x + '%';
                box.style.top = layer.y + '%';
            });

            resizeHandle.addEventListener('pointermove', function (e) {
                if (!isResizing) return;
                var dw = e.clientX - startX;
                if (layer.type === 'calories') {
                    var nextW = Math.max(48, origWidth + dw);
                    var nextScale = Math.max(40, Math.min(180, Math.round(origScale * (nextW / Math.max(48, origWidth)))));
                    layer.scale = nextScale;
                    var card = box.querySelector('.calorie-nutrition-card');
                    if (card) card.style.setProperty('--cal-scale', String(nextScale / 100));
                    syncCalorieScaleReadout(nextScale);
                    return;
                }
                var newW = Math.max(30, Math.min(500, origWidth + dw));
                box.style.width = newW + 'px';
                layer.widthPx = newW;

                if (layer.type === 'logo') {
                    layer.scale = Math.round((newW / 120) * 100);
                    if (state.selectedLayerId === layer.id && logoScaleSlider) {
                        logoScaleSlider.value = Math.max(20, Math.min(200, layer.scale));
                    }
                } else if (layer.type === 'image') {
                    layer.scale = Math.round((newW / 160) * 100);
                }
            });

            function endInteraction(e) {
                if (isDragging) {
                    isDragging = false;
                    try { box.releasePointerCapture(e.pointerId); } catch (err) {}
                    syncStudioDataInput();
                }
                if (isResizing) {
                    isResizing = false;
                    try { resizeHandle.releasePointerCapture(e.pointerId); } catch (err) {}
                    syncStudioDataInput();
                }
            }

            box.addEventListener('pointerup', endInteraction);
            box.addEventListener('pointercancel', endInteraction);
            resizeHandle.addEventListener('pointerup', endInteraction);
            resizeHandle.addEventListener('pointercancel', endInteraction);
        }

        function selectLayer(id) {
            state.selectedLayerId = id;
            document.querySelectorAll('.stage-layer-box').forEach(function (b) {
                b.classList.remove('selected', 'active-layer');
            });
            var targetDOM = document.getElementById('dom-' + id);
            if (targetDOM) {
                targetDOM.classList.add('selected', 'active-layer');
            }

            updateLayersListUI();
            updateInTabRemoveButtons();
            syncActiveTabForLayer(id);
            updateLogoTabUI();
        }

        function syncActiveTabForLayer(id) {
            var layer = findLayer(id);
            if (!layer) return;

            var tabName = layer.type;
            if (tabName === 'image') tabName = 'images';

            var tabBtn = document.querySelector('.studio-tab-btn[data-tab="' + tabName + '"]');
            if (tabBtn) tabBtn.click();

            populateTabControls(layer);
        }

        function populateTabControls(layer) {
            if (layer.type === 'calories') {
                var inVal = document.getElementById('calorie-input-val');
                var inSub = document.getElementById('calorie-input-sub');
                var inP = document.getElementById('calorie-input-protein');
                var inC = document.getElementById('calorie-input-carbs');
                var inF = document.getElementById('calorie-input-fat');
                var inFlame = document.getElementById('calorie-input-flame');
                if (inVal) inVal.value = layer.calories || 450;
                if (inSub) inSub.value = layer.subtitle || 'Per Serving';
                if (inP) inP.value = layer.protein || '24g';
                if (inC) inC.value = layer.carbs || '45g';
                if (inF) inF.value = layer.fat || '12g';
                if (inFlame) inFlame.checked = (layer.showFlame !== false);
                syncCalorieScaleReadout(calorieScaleOf(layer));
            } else if (layer.type === 'text') {
                var inTxt = document.getElementById('text-input-val');
                var inSize = document.getElementById('text-input-size');
                var inColor = document.getElementById('text-input-color');
                var inBg = document.getElementById('text-input-bg');
                if (inTxt) inTxt.value = layer.text || '';
                if (inSize) inSize.value = layer.fontSize || 24;
                if (inColor) inColor.value = layer.color || '#ffffff';
                if (inBg) inBg.value = layer.bgColor || 'rgba(15, 23, 42, 0.85)';
            } else if (layer.type === 'logo') {
                if (logoScaleSlider) logoScaleSlider.value = layer.scale || 100;
                if (logoOpacitySlider) logoOpacitySlider.value = layer.opacity !== undefined ? layer.opacity : 100;
                syncLogoOpacityReadout(layer.opacity !== undefined ? layer.opacity : 100);
                updateLogoTabUI();
            }
        }

        if (overlaysContainer) {
            overlaysContainer.addEventListener('pointerdown', function (e) {
                if (e.target === overlaysContainer) {
                    state.selectedLayerId = null;
                    document.querySelectorAll('.stage-layer-box').forEach(function (b) {
                        b.classList.remove('selected', 'active-layer');
                    });
                    updateLayersListUI();
                    updateInTabRemoveButtons();
                    updateLogoTabUI();
                }
            });
        }

        function getActiveLogoLayer() {
            if (state.selectedLayerId) {
                var cur = findLayer(state.selectedLayerId);
                if (cur && cur.type === 'logo') return cur;
            }
            var logos = state.layers.filter(function (l) { return l.type === 'logo'; });
            return logos.length ? logos[logos.length - 1] : null;
        }

        function updateLogoTabUI() {
            var logoLayers = state.layers.filter(function (l) { return l.type === 'logo'; });
            var activeLogo = getActiveLogoLayer();

            if (logoActiveTitle) {
                logoActiveTitle.textContent = activeLogo ? (activeLogo.title || 'Logo Overlay') : 'None Selected';
            }

            if (logoPillsList) {
                logoPillsList.innerHTML = '';
                if (logoLayers.length === 0) {
                    logoPillsList.innerHTML = '<span style="font-size:11px;color:#94a3b8;">No logos added yet.</span>';
                } else {
                    logoLayers.forEach(function (l, idx) {
                        var pill = document.createElement('button');
                        pill.type = 'button';
                        pill.className = 'logo-pill-btn' + (activeLogo && activeLogo.id === l.id ? ' active' : '');
                        pill.innerHTML = '<span>🏷️</span> ' + (l.title || ('Logo #' + (idx + 1)));
                        pill.onclick = function () {
                            selectLayer(l.id);
                        };
                        logoPillsList.appendChild(pill);
                    });
                }
            }

            if (activeLogo) {
                if (logoScaleSlider) logoScaleSlider.value = activeLogo.scale || 100;
                if (logoOpacitySlider) logoOpacitySlider.value = activeLogo.opacity !== undefined ? activeLogo.opacity : 100;
                syncLogoOpacityReadout(activeLogo.opacity !== undefined ? activeLogo.opacity : 100);
            }
        }

        // In-Tab Layer Removal Buttons Visibility & Handlers
        function updateInTabRemoveButtons() {
            var curLayer = findLayer(state.selectedLayerId);

            var hasText = (curLayer && curLayer.type === 'text') || findLayerByType('text');
            var hasLogo = getActiveLogoLayer();
            var hasImage = (curLayer && curLayer.type === 'image') || findLayerByType('image');
            var hasCal = (curLayer && curLayer.type === 'calories') || findLayerByType('calories');

            if (btnRemoveTextLayer) btnRemoveTextLayer.style.display = hasText ? 'flex' : 'none';
            if (btnRemoveLogoLayer) {
                if (hasLogo) {
                    btnRemoveLogoLayer.style.display = 'flex';
                    btnRemoveLogoLayer.innerHTML = '✕ Remove ' + (hasLogo.title || 'Selected Logo');
                } else {
                    btnRemoveLogoLayer.style.display = 'none';
                }
            }
            if (btnRemoveImageLayer) btnRemoveImageLayer.style.display = hasImage ? 'flex' : 'none';
            if (btnRemoveCalorieLayer) btnRemoveCalorieLayer.style.display = hasCal ? 'flex' : 'none';
        }

        if (btnRemoveTextLayer) {
            btnRemoveTextLayer.addEventListener('click', function () {
                var target = (state.selectedLayerId && findLayer(state.selectedLayerId)?.type === 'text')
                    ? findLayer(state.selectedLayerId)
                    : findLayerByType('text');
                if (target) removeLayer(target.id);
            });
        }

        if (btnRemoveLogoLayer) {
            btnRemoveLogoLayer.addEventListener('click', function () {
                var target = getActiveLogoLayer();
                if (target) removeLayer(target.id);
            });
        }

        if (btnRemoveImageLayer) {
            btnRemoveImageLayer.addEventListener('click', function () {
                var target = (state.selectedLayerId && findLayer(state.selectedLayerId)?.type === 'image')
                    ? findLayer(state.selectedLayerId)
                    : findLayerByType('image');
                if (target) removeLayer(target.id);
            });
        }

        if (btnRemoveCalorieLayer) {
            btnRemoveCalorieLayer.addEventListener('click', function () {
                var target = findLayerByType('calories');
                if (target) removeLayer(target.id);
            });
        }

        // Layers Stack UI
        function updateLayersListUI() {
            if (!layersStackList) return;
            layersStackList.innerHTML = '';

            if (layersCountBadge) {
                layersCountBadge.textContent = state.layers.length + ' Layers';
            }

            if (state.layers.length === 0) {
                layersStackList.innerHTML = '<div style="color:#94a3b8;font-size:13px;padding:12px;text-align:center;">No overlays added yet. Use the tabs above to add text, logo, images, or calories card.</div>';
                return;
            }

            var sorted = state.layers.slice().sort(function (a, b) {
                return (b.zIndex || 1) - (a.zIndex || 1);
            });

            sorted.forEach(function (layer) {
                var item = document.createElement('div');
                item.className = 'layer-card-item' + (state.selectedLayerId === layer.id ? ' active' : '');

                var left = document.createElement('div');
                left.className = 'layer-card-left';

                var icon = '📑';
                var title = 'Layer';
                if (layer.type === 'calories') { icon = '🔥'; title = 'Calories Card (' + (layer.calories || 450) + ' kcal)'; }
                else if (layer.type === 'text') { icon = '🔤'; title = layer.text || 'Text Layer'; }
                else if (layer.type === 'logo') {
                    icon = '<img src="' + (layer.url || '/images/annapoorna-logo.png') + '" class="layer-card-thumb">';
                    title = layer.title || 'Logo Overlay';
                }
                else if (layer.type === 'image') {
                    icon = '<img src="' + (layer.url || '') + '" class="layer-card-thumb">';
                    title = layer.title || 'Image Overlay';
                }

                left.innerHTML = '<span class="layer-card-icon">' + icon + '</span>' +
                                 '<div class="layer-card-info">' +
                                 '<strong>' + title + '</strong>' +
                                 '<small>Z-Order: #' + (layer.zIndex || 1) + '</small>' +
                                 '</div>';

                var actions = document.createElement('div');
                actions.className = 'layer-card-actions';

                var btnUp = document.createElement('button');
                btnUp.type = 'button';
                btnUp.className = 'btn-layer-action';
                btnUp.textContent = '↑';
                btnUp.title = 'Bring Forward';
                btnUp.onclick = function (e) {
                    e.stopPropagation();
                    moveLayerZ(layer.id, 1);
                };

                var btnDown = document.createElement('button');
                btnDown.type = 'button';
                btnDown.className = 'btn-layer-action';
                btnDown.textContent = '↓';
                btnDown.title = 'Send Backward';
                btnDown.onclick = function (e) {
                    e.stopPropagation();
                    moveLayerZ(layer.id, -1);
                };

                var btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.className = 'btn-layer-action delete';
                btnDel.textContent = '✕';
                btnDel.title = 'Delete Layer';
                btnDel.onclick = function (e) {
                    e.stopPropagation();
                    removeLayer(layer.id);
                };

                actions.appendChild(btnUp);
                actions.appendChild(btnDown);
                actions.appendChild(btnDel);

                item.appendChild(left);
                item.appendChild(actions);

                item.addEventListener('click', function () {
                    selectLayer(layer.id);
                });

                layersStackList.appendChild(item);
            });
        }

        function moveLayerZ(id, delta) {
            var layer = findLayer(id);
            if (!layer) return;
            layer.zIndex = Math.max(1, (layer.zIndex || 1) + delta);
            renderOverlays();
            updateLayersListUI();
            syncStudioDataInput();
        }

        function removeLayer(id) {
            state.layers = state.layers.filter(function (l) { return l.id !== id; });
            if (state.selectedLayerId === id) {
                state.selectedLayerId = null;
            }
            renderOverlays();
            updateLayersListUI();
            updateInTabRemoveButtons();
            updateLogoTabUI();
            syncStudioDataInput();
        }

        // ==========================================
        // 1. CALORIES CARD
        // ==========================================
        function addCaloriesLayer(params) {
            var id = 'layer-cal-' + Date.now();
            var calLayer = Object.assign({
                id: id,
                type: 'calories',
                calories: 450,
                subtitle: 'Per Serving',
                protein: '24g',
                carbs: '45g',
                fat: '12g',
                theme: 'dark-glass',
                showFlame: true,
                scale: 100,
                x: 60,
                y: 65,
                zIndex: state.layers.length + 5
            }, params || {});

            state.layers.push(calLayer);
            selectLayer(id);
            renderOverlays();
            updateLayersListUI();
            updateInTabRemoveButtons();
            syncStudioDataInput();
        }

        var btnAddCalorie = document.getElementById('btn-add-calorie-layer');
        if (btnAddCalorie) {
            btnAddCalorie.addEventListener('click', function () {
                var existing = findLayerByType('calories');
                if (existing) {
                    selectLayer(existing.id);
                } else {
                    addCaloriesLayer();
                }
            });
        }

        ['calorie-input-val', 'calorie-input-sub', 'calorie-input-protein', 'calorie-input-carbs', 'calorie-input-fat', 'calorie-input-flame'].forEach(function (elId) {
            var el = document.getElementById(elId);
            if (!el) return;
            el.addEventListener('input', function () {
                var layer = findLayerByType('calories');
                if (!layer) {
                    addCaloriesLayer();
                    layer = findLayerByType('calories');
                }
                if (elId === 'calorie-input-val') layer.calories = el.value;
                if (elId === 'calorie-input-sub') layer.subtitle = el.value;
                if (elId === 'calorie-input-protein') layer.protein = el.value;
                if (elId === 'calorie-input-carbs') layer.carbs = el.value;
                if (elId === 'calorie-input-fat') layer.fat = el.value;
                if (elId === 'calorie-input-flame') layer.showFlame = el.checked;

                renderOverlays();
                syncStudioDataInput();
            });
        });

        var calorieScaleSlider = document.getElementById('calorie-scale-slider');
        if (calorieScaleSlider) {
            calorieScaleSlider.addEventListener('input', function () {
                var layer = findLayerByType('calories');
                if (!layer) {
                    addCaloriesLayer();
                    layer = findLayerByType('calories');
                }
                if (!layer) return;
                layer.scale = parseInt(calorieScaleSlider.value, 10) || 100;
                syncCalorieScaleReadout(layer.scale);
                renderOverlays();
                syncStudioDataInput();
            });
        }

        // ==========================================
        // 2. TEXT LAYER
        // ==========================================
        var btnAddText = document.getElementById('btn-add-text-layer');
        var activeTextPresetKey = null;

        function textStyleOnly(preset) {
            var style = Object.assign({}, preset || {});
            delete style.text;
            delete style.fontSize;
            delete style.color;
            return style;
        }

        function activeTextPreset() {
            if (activeTextPresetKey && textStylePresets[activeTextPresetKey]) {
                return textStylePresets[activeTextPresetKey];
            }
            var card = document.querySelector('.text-style-card.active');
            var key = card ? card.getAttribute('data-preset') : '';
            return (key && textStylePresets[key]) ? textStylePresets[key] : null;
        }

        function textLayerForStyleChange() {
            var selected = findLayer(state.selectedLayerId);
            if (selected && selected.type === 'text') return selected;
            var texts = state.layers.filter(function (layer) { return layer.type === 'text'; });
            var typed = textInputVal ? textInputVal.value : '';
            if (typed) {
                for (var i = texts.length - 1; i >= 0; i--) {
                    if (texts[i].text === typed) return texts[i];
                }
            }
            return texts.length ? texts[texts.length - 1] : null;
        }

        if (btnAddText) {
            btnAddText.addEventListener('click', function () {
                var id = 'layer-txt-' + Date.now();
                var preset = activeTextPreset();
                var typed = textInputVal ? textInputVal.value.trim() : '';
                var selected = findLayer(state.selectedLayerId);
                var fieldIsCurrentLayer = !!(selected && selected.type === 'text' && typed === String(selected.text || '').trim());
                var textVal = (preset && (!typed || fieldIsCurrentLayer))
                    ? (preset.text || 'Text')
                    : (typed || 'Text');
                var size = textSizeInput ? parseInt(textSizeInput.value, 10) : 24;
                var color = textColorInput ? textColorInput.value : '#ffffff';
                var existingTexts = state.layers.filter(function (layer) { return layer.type === 'text'; }).length;
                var txtLayer = Object.assign({
                    id: id,
                    type: 'text',
                    text: textVal,
                    fontSize: size || 24,
                    color: color || '#ffffff',
                    bgColor: 'rgba(15, 23, 42, 0.85)',
                    fontFamily: 'Inter, sans-serif',
                    fontWeight: '700',
                    textAlign: 'center',
                    x: Math.max(18, Math.min(82, 50 + (existingTexts % 3) * 8)),
                    y: Math.max(16, Math.min(84, 22 + existingTexts * 12)),
                    zIndex: state.layers.length + 5
                }, textStyleOnly(preset));
                txtLayer.text = textVal;
                txtLayer.fontSize = size || 24;
                txtLayer.color = color || '#ffffff';
                state.layers.push(txtLayer);
                selectLayer(id);
                renderOverlays();
                updateLayersListUI();
                updateInTabRemoveButtons();
                syncStudioDataInput();
            });
        }

        var textInputVal = document.getElementById('text-input-val');
        var textSizeInput = document.getElementById('text-input-size');
        var textColorInput = document.getElementById('text-input-color');
        var textBgInput = document.getElementById('text-input-bg');

        if (textInputVal) {
            textInputVal.addEventListener('input', function () {
                var layer = findLayer(state.selectedLayerId) || findLayerByType('text');
                if (layer && layer.type === 'text') {
                    layer.text = textInputVal.value;
                    renderOverlays();
                    syncStudioDataInput();
                }
            });
        }

        if (textSizeInput) {
            textSizeInput.addEventListener('input', function () {
                var layer = findLayer(state.selectedLayerId) || findLayerByType('text');
                if (layer && layer.type === 'text') {
                    layer.fontSize = parseInt(textSizeInput.value, 10);
                    renderOverlays();
                    syncStudioDataInput();
                }
            });
        }

        if (textColorInput) {
            textColorInput.addEventListener('input', function () {
                var layer = findLayer(state.selectedLayerId) || findLayerByType('text');
                if (layer && layer.type === 'text') {
                    layer.color = textColorInput.value;
                    renderOverlays();
                    syncStudioDataInput();
                }
            });
        }

        if (textBgInput) {
            textBgInput.addEventListener('input', function () {
                var layer = findLayer(state.selectedLayerId) || findLayerByType('text');
                if (layer && layer.type === 'text') {
                    layer.bgColor = textBgInput.value;
                    renderOverlays();
                    syncStudioDataInput();
                }
            });
        }

        // 15 Text Style Presets (Exact Image 2 & 3 Replica)
        var textStylePresets = {
            'title': { text: 'Title text', fontFamily: "'Inter', sans-serif", fontWeight: '800', fontSize: 28, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'regular': { text: 'Regular text', fontFamily: "'Inter', sans-serif", fontWeight: '400', fontSize: 20, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'handwrite': { text: 'Hand Write', fontFamily: "'Dancing Script', 'Caveat', cursive", fontWeight: '700', fontSize: 26, color: '#ffffff', bgColor: 'transparent', fontStyle: 'italic', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'italic': { text: 'Italic Text', fontFamily: "'Georgia', serif", fontWeight: '500', fontSize: 22, color: '#ffffff', bgColor: 'transparent', fontStyle: 'italic', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'underline': { text: 'Underline', fontFamily: "'Inter', sans-serif", fontWeight: '600', fontSize: 22, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'underline', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'uppercase': { text: 'UPPERCASE', fontFamily: "'Inter', sans-serif", fontWeight: '800', fontSize: 20, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'uppercase', letterSpacing: '0.08em', stroke: false, borderRadius: '8px' },
            'rounded': { text: 'Rounded', fontFamily: "'Inter', sans-serif", fontWeight: '600', fontSize: 20, color: '#ffffff', bgColor: '#334155', borderRadius: '999px', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, padding: '8px 20px' },
            'black': { text: 'BLACK', fontFamily: "'Inter', sans-serif", fontWeight: '800', fontSize: 20, color: '#ffffff', bgColor: '#000000', borderRadius: '6px', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, border: '1px solid #334155' },
            'white': { text: 'WHITE', fontFamily: "'Inter', sans-serif", fontWeight: '800', fontSize: 20, color: '#000000', bgColor: '#ffffff', borderRadius: '6px', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false },
            'classic': { text: 'Classic', fontFamily: "'Playfair Display', serif", fontWeight: '600', fontSize: 24, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'meme': { text: 'MEME TEXT', fontFamily: "'Impact', sans-serif", fontWeight: '900', fontSize: 26, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'uppercase', letterSpacing: '0.04em', stroke: true, borderRadius: '8px' },
            'spacing': { text: 'S p a c i n g', fontFamily: "'Inter', sans-serif", fontWeight: '600', fontSize: 18, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'uppercase', letterSpacing: '0.35em', stroke: false, borderRadius: '8px' },
            'manuscript': { text: 'Manuscript', fontFamily: "'Great Vibes', cursive", fontWeight: '500', fontSize: 28, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' },
            'strict': { text: 'STRICT', fontFamily: "'Arial Narrow', 'Impact', sans-serif", fontWeight: '900', fontSize: 24, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'uppercase', letterSpacing: '-0.02em', stroke: false, borderRadius: '8px' },
            'cheerful': { text: 'Cheerful', fontFamily: "'Pacifico', cursive", fontWeight: '500', fontSize: 24, color: '#ffffff', bgColor: 'transparent', fontStyle: 'normal', textDecoration: 'none', textTransform: 'none', letterSpacing: 'normal', stroke: false, borderRadius: '8px' }
        };

        document.querySelectorAll('.text-style-card').forEach(function (card) {
            card.addEventListener('click', function () {
                var presetKey = card.getAttribute('data-preset');
                var preset = textStylePresets[presetKey];
                if (!preset) return;

                document.querySelectorAll('.text-style-card').forEach(function (c) { c.classList.remove('active'); });
                card.classList.add('active');
                activeTextPresetKey = presetKey;

                var currentLayer = textLayerForStyleChange();
                if (!currentLayer) return;

                var keptText = currentLayer.text;
                var keptSize = currentLayer.fontSize;
                var keptColor = currentLayer.color;
                Object.assign(currentLayer, textStyleOnly(preset));
                currentLayer.text = keptText;
                currentLayer.fontSize = keptSize;
                currentLayer.color = keptColor;
                selectLayer(currentLayer.id);
                if (textInputVal) textInputVal.value = keptText || '';
                if (textSizeInput) textSizeInput.value = keptSize || 24;
                if (textColorInput) textColorInput.value = keptColor || '#ffffff';
                if (textBgInput && currentLayer.bgColor) textBgInput.value = currentLayer.bgColor;
                renderOverlays();
                syncStudioDataInput();
            });
        });
        var btnAddLogo = document.getElementById('btn-add-logo-layer');
        var logoFileInput = document.getElementById('logo-file-input');
        var logoScaleSlider = document.getElementById('logo-scale-slider');
        var logoOpacitySlider = document.getElementById('logo-opacity-slider');

        function addLogoLayer(url, customTitle) {
            var logoLayers = state.layers.filter(function (l) { return l.type === 'logo'; });
            var count = logoLayers.length + 1;
            var id = 'layer-logo-' + Date.now() + '-' + Math.floor(Math.random() * 1000);

            // Stagger position slightly if multiple logos exist
            var offset = ((count - 1) % 5) * 6;
            var posX = Math.max(10, Math.min(88, 88 - offset));
            var posY = Math.max(10, Math.min(88, 12 + offset));

            var logoLayer = {
                id: id,
                type: 'logo',
                title: customTitle || ('Logo #' + count),
                url: url || config.defaultLogoUrl || '/images/annapoorna-logo.png',
                scale: 100,
                opacity: 100,
                x: posX,
                y: posY,
                zIndex: state.layers.length + 5
            };

            state.layers.push(logoLayer);
            selectLayer(id);
            renderOverlays();
            updateLayersListUI();
            updateInTabRemoveButtons();
            updateLogoTabUI();
            syncStudioDataInput();
            return logoLayer;
        }

        if (btnAddLogo) {
            btnAddLogo.addEventListener('click', function () {
                if (logoFileInput) {
                    logoFileInput.value = '';
                    logoFileInput.click();
                }
            });
        }

        if (btnAddDefaultLogo) {
            btnAddDefaultLogo.addEventListener('click', function () {
                addLogoLayer(config.defaultLogoUrl || '/images/annapoorna-logo.png', 'Annapoorna Logo');
            });
        }

        function vegMarkDataUrl() {
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
                + '<rect x="8" y="8" width="144" height="144" rx="18" fill="#ffffff" stroke="#0b7a28" stroke-width="12"/>'
                + '<circle cx="80" cy="80" r="40" fill="#0b7a28"/>'
                + '</svg>';
            return 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(svg);
        }

        var btnAddVegLogo = document.getElementById('btn-add-veg-logo');
        if (btnAddVegLogo) {
            btnAddVegLogo.addEventListener('click', function () {
                var layer = addLogoLayer(vegMarkDataUrl(), 'Veg Logo');
                if (!layer) return;
                layer.scale = 70;
                layer.opacity = 100;
                layer.x = 88;
                layer.y = 14;
                layer.widthPx = null;
                renderOverlays();
                updateLogoTabUI();
                syncStudioDataInput();
            });
        }

        function syncLogoOpacityReadout(value) {
            var el = document.getElementById('logo-opacity-val');
            if (el) el.textContent = value + '%';
        }

        if (logoFileInput) {
            logoFileInput.addEventListener('change', function (e) {
                var file = e.target.files && e.target.files[0];
                if (!file) return;

                var reader = new FileReader();
                reader.onload = function (evt) {
                    var logoLayers = state.layers.filter(function (l) { return l.type === 'logo'; });
                    var titleName = 'Logo #' + (logoLayers.length + 1);
                    addLogoLayer(evt.target.result, titleName);
                    logoFileInput.value = '';
                };
                reader.readAsDataURL(file);
            });
        }

        // Sizing active logo box directly on slider input so blue dotted line wraps tight
        if (logoScaleSlider) {
            logoScaleSlider.addEventListener('input', function () {
                var layer = getActiveLogoLayer();
                if (layer) {
                    layer.scale = parseInt(logoScaleSlider.value, 10);
                    var stageWidth = stageViewport ? (stageViewport.clientWidth || 600) : 600;
                    var calcW = Math.max(30, Math.min(stageWidth * 0.9, Math.round(120 * (layer.scale / 100))));
                    layer.widthPx = calcW;
                    var box = document.getElementById('dom-' + layer.id);
                    if (box) {
                        box.style.width = calcW + 'px';
                    }
                    syncStudioDataInput();
                }
            });
        }

        if (logoOpacitySlider) {
            logoOpacitySlider.addEventListener('input', function () {
                var layer = getActiveLogoLayer();
                if (layer) {
                    layer.opacity = parseInt(logoOpacitySlider.value, 10);
                    syncLogoOpacityReadout(layer.opacity);
                    renderOverlays();
                    syncStudioDataInput();
                }
            });
        }

        // ==========================================
        // 4. IMAGES / STICKERS OVERLAY LAYER
        // ==========================================
        var btnAddImage = document.getElementById('btn-add-image-layer');
        var imageFileInput = document.getElementById('image-overlay-input');

        if (btnAddImage) {
            btnAddImage.addEventListener('click', function () {
                if (imageFileInput) imageFileInput.click();
            });
        }

        if (imageFileInput) {
            imageFileInput.addEventListener('change', function (e) {
                var file = e.target.files && e.target.files[0];
                if (!file) return;

                var reader = new FileReader();
                reader.onload = function (evt) {
                    var id = 'layer-img-' + Date.now();
                    var imgLayer = {
                        id: id,
                        type: 'image',
                        url: evt.target.result,
                        scale: 100,
                        opacity: 100,
                        x: 50,
                        y: 50,
                        zIndex: state.layers.length + 5
                    };
                    state.layers.push(imgLayer);
                    selectLayer(id);
                    renderOverlays();
                    updateLayersListUI();
                    updateInTabRemoveButtons();
                    syncStudioDataInput();
                };
                reader.readAsDataURL(file);
            });
        }

        // Preset Alignment Position Buttons (Center-based percentages for translate -50%, -50%)
        document.querySelectorAll('.btn-pos-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var pos = btn.getAttribute('data-pos');
                var layer = findLayer(state.selectedLayerId) || state.layers[state.layers.length - 1];
                if (!layer) return;

                if (pos === 'top-left') { layer.x = 14; layer.y = 14; }
                else if (pos === 'top-center') { layer.x = 50; layer.y = 14; }
                else if (pos === 'top-right') { layer.x = 86; layer.y = 14; }
                else if (pos === 'center') { layer.x = 50; layer.y = 50; }
                else if (pos === 'bottom-left') { layer.x = 14; layer.y = 86; }
                else if (pos === 'bottom-center') { layer.x = 50; layer.y = 86; }
                else if (pos === 'bottom-right') { layer.x = 86; layer.y = 86; }

                renderOverlays();
                syncStudioDataInput();
            });
        });

        // Form Submission Serialization
        function syncStudioDataInput() {
            if (!inputStudioData) return;
            var data = {
                aspectRatio: state.aspectRatio,
                fitMode: state.fitMode,
                trimStart: state.trimStart,
                trimEnd: state.trimEnd,
                crop: state.crop,
                imageAdjust: state.imageAdjust,
                videoAdjust: state.videoAdjust,
                videoAnimation: state.videoAnimation,
                animationDuration: state.animationDuration,
                layersPinnedToPicture: !!state.layersPinnedToPicture,
                layers: state.layers
            };
            inputStudioData.value = JSON.stringify(data);
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                if (!state.isEdit && (!fileInput.files || fileInput.files.length === 0)) {
                    e.preventDefault();
                    alert('Please select or drop a video or image file to upload.');
                    if (dropzoneCard) dropzoneCard.scrollIntoView({ behavior: 'smooth' });
                    return false;
                }

                syncStudioDataInput();

                var loadingOverlay = document.getElementById('studio-upload-loading');
                if (loadingOverlay) {
                    loadingOverlay.style.display = 'flex';
                }

                var saveBtn = document.querySelector('.btn-studio-save');
                if (saveBtn) {
                    saveBtn.disabled = true;
                    saveBtn.innerHTML = '<span>⏳</span> Uploading & Saving...';
                }
            });
        }

        // Category Auto-suggestion
        var categorySelect = document.getElementById('category');
        if (categorySelect) {
            categorySelect.addEventListener('change', function () {
                if (categorySelect.value === 'Food & Nutrition' && !findLayerByType('calories')) {
                    addCaloriesLayer();
                }
            });
        }

        // Initialize state
        initializeStudio();
        syncStudioDataInput();

        // Return controller API
        return {
            getState: function () { return state; },
            setState: function (newState) {
                Object.assign(state, newState);
                initializeStudio();
                syncStudioDataInput();
            },
            resetForCreate: function () {
                state.isEdit = false;
                state.mediaType = 'none';
                state.mediaUrl = null;
                originalMediaSrc = null;
                state.duration = 0;
                state.trimStart = 0;
                state.trimEnd = 0;
                state.isPlaying = false;
                state.selectedLayerId = null;
                state.layers = [];
                state.layersPinnedToPicture = false;
                pinInProgress = false;
                state.crop = {
                    active: false,
                    x: 0,
                    y: 0,
                    width: 100,
                    height: 100,
                    aspectRatio: null,
                    aspectRatioLabel: 'Freeform'
                };
                state.imageAdjust = {
                    rotation: 0,
                    flipH: false,
                    flipV: false,
                    zoom: 100,
                    cropped: false,
                    croppedData: null,
                    cropWidth: null,
                    cropHeight: null
                };
                state.aspectRatio = '16:9';
                state.fitMode = 'contain';
                currentCropRatio = NaN;
                currentCropRatioLabel = 'Freeform';

                if (fileInput) fileInput.value = '';
                if (form) form.reset();
                if (inputMethodSpoof) inputMethodSpoof.disabled = true;
                if (form) form.action = '/media';
                if (inputCompositeImage) inputCompositeImage.value = '';
                syncAspectRatioChrome();

                if (dropzoneCard) dropzoneCard.style.display = 'block';
                if (fileBanner) fileBanner.style.display = 'none';
                if (studioWorkspace) studioWorkspace.style.display = 'none';

                renderOverlays();
                updateLayersListUI();
                updateInTabRemoveButtons();
                syncStudioDataInput();
                historyStack = [];
                historyIndex = -1;
                updateHistoryButtonsUI();
            },
            setupForEdit: function (data) {
                state.isEdit = true;
                state.mediaType = (data.typeRaw || '').toLowerCase() === 'video' ? 'video' : 'image';
                state.mediaUrl = data.url;
                originalMediaSrc = data.url;
                state.duration = parseFloat(data.durationSeconds || 0);
                state.trimStart = (data.trimStart !== null && data.trimStart !== '' && data.trimStart !== undefined) ? parseFloat(data.trimStart) : 0;
                state.trimEnd = (data.trimEnd !== null && data.trimEnd !== '' && data.trimEnd !== undefined) ? parseFloat(data.trimEnd) : (parseFloat(data.durationSeconds || 0) || 10);
                state.isPlaying = false;
                state.selectedLayerId = null;

                var studioData = {};
                try {
                    studioData = typeof data.studioData === 'string' ? JSON.parse(data.studioData) : (data.studioData || {});
                } catch (e) {
                    studioData = {};
                }

                state.layers = (studioData && studioData.layers) ? studioData.layers : [];
                state.aspectRatio = (studioData && studioData.aspectRatio) ? studioData.aspectRatio : '16:9';
                state.fitMode = (studioData && studioData.fitMode) ? studioData.fitMode : 'contain';

                state.crop = (studioData && studioData.crop) ? Object.assign({
                    active: false,
                    x: 0,
                    y: 0,
                    width: 100,
                    height: 100,
                    aspectRatio: null,
                    aspectRatioLabel: 'Freeform'
                }, studioData.crop) : {
                    active: false,
                    x: 0,
                    y: 0,
                    width: 100,
                    height: 100,
                    aspectRatio: null,
                    aspectRatioLabel: 'Freeform'
                };

                state.imageAdjust = (studioData && studioData.imageAdjust) ? Object.assign({
                    rotation: 0,
                    flipH: false,
                    flipV: false,
                    zoom: 100,
                    cropped: false,
                    croppedData: null,
                    cropWidth: null,
                    cropHeight: null
                }, studioData.imageAdjust) : {
                    rotation: 0,
                    flipH: false,
                    flipV: false,
                    zoom: 100,
                    cropped: false,
                    croppedData: null,
                    cropWidth: null,
                    cropHeight: null
                };

                state.videoAdjust = (studioData && studioData.videoAdjust) ? Object.assign({
                    rotation: 0,
                    flipH: false,
                    flipV: false,
                    brightness: 100,
                    contrast: 100,
                    saturation: 100,
                    blur: 0,
                    opacity: 100
                }, studioData.videoAdjust) : {
                    rotation: 0,
                    flipH: false,
                    flipV: false,
                    brightness: 100,
                    contrast: 100,
                    saturation: 100,
                    blur: 0,
                    opacity: 100
                };
                state.videoAnimation = (studioData && studioData.videoAnimation) || 'none';
                state.animationDuration = (studioData && studioData.animationDuration) || 1.0;
                state.layersPinnedToPicture = !!(studioData && studioData.layersPinnedToPicture);
                pinInProgress = false;

                // Sync video adjustments UI controls
                if (sliderBrightness) sliderBrightness.value = state.videoAdjust.brightness;
                if (sliderContrast) sliderContrast.value = state.videoAdjust.contrast;
                if (sliderSaturation) sliderSaturation.value = state.videoAdjust.saturation;
                if (sliderBlur) sliderBlur.value = state.videoAdjust.blur;
                if (sliderOpacity) sliderOpacity.value = state.videoAdjust.opacity;

                var vb = document.getElementById('val-brightness'); if (vb) vb.textContent = state.videoAdjust.brightness + '%';
                var vc = document.getElementById('val-contrast'); if (vc) vc.textContent = state.videoAdjust.contrast + '%';
                var vs = document.getElementById('val-saturation'); if (vs) vs.textContent = state.videoAdjust.saturation + '%';
                var vbl = document.getElementById('val-blur'); if (vbl) vbl.textContent = state.videoAdjust.blur + 'px';
                var vo = document.getElementById('val-opacity'); if (vo) vo.textContent = state.videoAdjust.opacity + '%';

                var animItems = document.querySelectorAll('.btn-anim-item');
                animItems.forEach(function (btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-anim') === state.videoAnimation);
                });
                if (animDurationSlider) animDurationSlider.value = state.animationDuration;
                if (animDurationReadout) animDurationReadout.textContent = state.animationDuration.toFixed(1) + 's';

                if (form) form.action = '/media/' + data.id;
                if (inputMethodSpoof) {
                    inputMethodSpoof.value = 'PUT';
                    inputMethodSpoof.disabled = false;
                }

                if (inputMediaName) inputMediaName.value = data.name || '';
                var catEl = document.getElementById('category');
                if (catEl && data.category) catEl.value = data.category;
                var tagsEl = document.getElementById('tags');
                if (tagsEl) tagsEl.value = data.tags || '';
                var descEl = document.getElementById('description');
                if (descEl) descEl.value = data.description || '';

                if (fileNameDisplay) fileNameDisplay.textContent = data.name;
                if (fileSizeDisplay) fileSizeDisplay.textContent = data.size || '';
                if (fileTypeDisplay) fileTypeDisplay.textContent = data.type || '';

                if (dropzoneCard) dropzoneCard.style.display = 'none';
                if (fileBanner) fileBanner.style.display = 'flex';
                if (studioWorkspace) studioWorkspace.style.display = 'flex';

                initializeStudio();
                applyVideoAdjustments();
                applyImageAdjustments();
                syncStudioDataInput();
                historyStack = [];
                historyIndex = -1;
                captureSnapshot('initial');
            },
            pausePlayback: function () {
                if (stageVideo) stageVideo.pause();
                state.isPlaying = false;
                updatePlayButtonUI();
            },
            fitStageToPicture: fitStageAndPinLayers
        };
    }

    // Expose Global Studio Modals on Window
    window.openStudioModal = function (mode, data) {
        var modal = document.getElementById('media-studio-modal');
        if (!modal) return;

        if (!studioInstance) {
            studioInstance = MediaStudioController();
        }

        var modalTitle = document.getElementById('studio-modal-title');
        var saveBtn = document.querySelector('.btn-studio-save');

        if (mode === 'edit' && data) {
            if (modalTitle) modalTitle.textContent = 'EDIT & CUSTOMIZE: ' + (data.name || 'Media');
            if (saveBtn) saveBtn.innerHTML = '<span>💾</span> Save Changes & Layout';
            if (studioInstance) studioInstance.setupForEdit(data);
        } else {
            if (modalTitle) modalTitle.textContent = 'ADD & CUSTOMIZE MEDIA';
            if (saveBtn) saveBtn.innerHTML = '<span>💾</span> Upload & Save to Media Library';
            if (studioInstance) studioInstance.resetForCreate();
        }

        if (modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }
        document.body.classList.add('studio-modal-open');
        modal.style.display = 'flex';
        if (studioInstance && studioInstance.fitStageToPicture) {
            studioInstance.fitStageToPicture();
        }

        // Integrate with Browser History: push #studio state so browser Back button closes studio and stays on /media
        try {
            if (window.location.hash !== '#studio') {
                window.history.pushState({ studioModalOpen: true }, '', '#studio');
            }
        } catch (e) {}
    };

    window.closeStudioModal = function (popHistory) {
        if (typeof popHistory === 'undefined') popHistory = true;

        var modal = document.getElementById('media-studio-modal');
        if (modal) modal.style.display = 'none';
        document.body.classList.remove('studio-modal-open');
        if (studioInstance) studioInstance.pausePlayback();

        // Also ensure any child modal like cropper is dismissed
        var cropModal = document.getElementById('interactive-cropper-modal');
        if (cropModal) cropModal.style.display = 'none';

        // Clean up hash if user clicked back/close button
        if (popHistory && window.location.hash === '#studio') {
            try {
                window.history.back();
            } catch (e) {
                window.history.replaceState(null, '', window.location.pathname + window.location.search);
            }
        }
    };

    // Popstate event handler: catches browser's Back button when studio modal is active
    window.addEventListener('popstate', function (e) {
        var modal = document.getElementById('media-studio-modal');
        if (modal && modal.style.display !== 'none' && modal.style.display !== '') {
            // Dismiss studio modal and keep user on /media without navigating back to dashboard
            window.closeStudioModal(false);
        }
        var cropModal = document.getElementById('interactive-cropper-modal');
        if (cropModal && cropModal.style.display !== 'none' && cropModal.style.display !== '') {
            cropModal.style.display = 'none';
        }
    });


    window.openStudioModalForSelected = async function () {
        var checked = document.querySelector('.zt-media-cb:checked');
        if (!checked) {
            alert('Please select a media item to edit.');
            return;
        }

        var row = checked.closest('.zt-media-tr');
        if (!row) return;

        var data = {
            id: row.getAttribute('data-media-id'),
            uuid: row.getAttribute('data-uuid'),
            name: row.getAttribute('data-name'),
            type: row.getAttribute('data-type'),
            typeRaw: row.getAttribute('data-type-raw'),
            size: row.getAttribute('data-size'),
            url: row.getAttribute('data-url'),
            durationSeconds: row.getAttribute('data-duration-seconds'),
            trimStart: row.getAttribute('data-trim-start'),
            trimEnd: row.getAttribute('data-trim-end'),
            category: row.getAttribute('data-category'),
            tags: row.getAttribute('data-tags'),
            description: row.getAttribute('data-description'),
            studioData: row.getAttribute('data-studio-data')
        };

        if (row.dataset.studioDataUrl) {
            try {
                data.studioData = await window.loadMediaStudioData(row);
            } catch (error) {
                alert('Could not load the saved media edits. Please try again.');
                return;
            }
            if (!checked.checked) return;
        }

        window.openStudioModal('edit', data);
    };

    // Broadcast Preview Simulation Modal
    window.previewBroadcastModal = function () {
        if (!studioInstance) return;
        var state = studioInstance.getState();

        var bModal = document.getElementById('broadcast-preview-modal');
        var bVideo = document.getElementById('broadcast-video');
        var bImage = document.getElementById('broadcast-image');
        var bOverlays = document.getElementById('broadcast-overlays');

        if (!bModal) return;

        if (bModal.parentNode !== document.body) {
            document.body.appendChild(bModal);
        }

        bOverlays.innerHTML = '';

        (function sizeBroadcastFrame() {
            var frame = document.getElementById('broadcast-preview-frame');
            if (!frame) return;
            var ratio = stageAspectNumber(state.aspectRatio);
            var maxW = Math.min(window.innerWidth * 0.9, 1100);
            var maxH = Math.max(220, window.innerHeight - 150);
            var width = maxW;
            var height = width / ratio;
            if (height > maxH) {
                height = maxH;
                width = height * ratio;
            }
            frame.style.width = Math.round(width) + 'px';
            frame.style.height = Math.round(height) + 'px';
            frame.style.maxWidth = '100%';
            frame.style.maxHeight = 'none';
            frame.style.aspectRatio = (state.aspectRatio || '16:9').replace(':', ' / ');
            frame.style.setProperty('--preview-ratio', String(ratio));
        })();

        if (state.mediaType === 'video') {
            bImage.style.display = 'none';
            bVideo.style.display = 'block';
            bVideo.src = state.mediaUrl;
            bVideo.currentTime = state.trimStart || 0;
            bVideo.play().catch(function () {});

            var c = state.crop;
            if (c && c.active && c.width > 0 && c.height > 0) {
                var wF = c.width / 100;
                var hF = c.height / 100;
                bVideo.style.width = (100 / wF) + '%';
                bVideo.style.height = (100 / hF) + '%';
                bVideo.style.marginLeft = (-c.x / wF) + '%';
                bVideo.style.marginTop = (-c.y / hF) + '%';
                bVideo.style.maxWidth = 'none';
                bVideo.style.maxHeight = 'none';
                bVideo.style.objectFit = 'cover';
                if (bVideo.parentElement) bVideo.parentElement.style.overflow = 'hidden';
            } else {
                bVideo.style.width = '100%';
                bVideo.style.height = '100%';
                bVideo.style.marginLeft = '0';
                bVideo.style.marginTop = '0';
                bVideo.style.maxWidth = '100%';
                bVideo.style.maxHeight = '100%';
                bVideo.style.objectFit = state.fitMode === 'cover' ? 'cover' : 'contain';
            }

            var vAdj = state.videoAdjust || {};
            var vScaleX = vAdj.flipH ? -1 : 1;
            var vScaleY = vAdj.flipV ? -1 : 1;
            bVideo.style.transformOrigin = 'center center';
            bVideo.style.transform = 'rotate(' + (vAdj.rotation || 0) + 'deg) scale(' + vScaleX + ', ' + vScaleY + ')';
            bVideo.style.filter = mediaFilterCss(vAdj);

            bVideo.ontimeupdate = function () {
                if (bVideo.currentTime >= state.trimEnd) {
                    bVideo.currentTime = state.trimStart || 0;
                    bVideo.play().catch(function () {});
                }
            };
        } else {
            bVideo.pause();
            bVideo.style.display = 'none';
            bImage.style.display = 'block';
            var activeImg = (state.imageAdjust && state.imageAdjust.cropped && state.imageAdjust.croppedData)
                ? state.imageAdjust.croppedData
                : state.mediaUrl;
            bImage.src = activeImg;

            var cImg = state.crop;
            if (cImg && cImg.active && (!state.imageAdjust || !state.imageAdjust.croppedData) && cImg.width > 0 && cImg.height > 0 && cImg.width <= 100 && cImg.height <= 100) {
                var wF = cImg.width / 100;
                var hF = cImg.height / 100;
                bImage.style.width = (100 / wF) + '%';
                bImage.style.height = (100 / hF) + '%';
                bImage.style.marginLeft = (-cImg.x / wF) + '%';
                bImage.style.marginTop = (-cImg.y / hF) + '%';
                bImage.style.maxWidth = 'none';
                bImage.style.maxHeight = 'none';
                bImage.style.objectFit = 'cover';
                if (bImage.parentElement) bImage.parentElement.style.overflow = 'hidden';
            } else {
                bImage.style.width = '100%';
                bImage.style.height = '100%';
                bImage.style.marginLeft = '0';
                bImage.style.marginTop = '0';
                bImage.style.maxWidth = '100%';
                bImage.style.maxHeight = '100%';
            }

            bImage.style.objectFit = state.fitMode === 'cover' ? 'cover' : 'contain';
            bImage.style.transformOrigin = 'center center';
            bImage.style.transform = imageAdjustTransform(state.imageAdjust, stageAspectNumber(state.aspectRatio), state.fitMode);
            bImage.style.filter = mediaFilterCss(state.videoAdjust);
        }

        // Render layers identically to TV signage
        state.layers.forEach(function (layer) {
            if (layer.visible === false) return;
            var box = document.createElement('div');
            box.style.position = 'absolute';
            box.style.left = (layer.x || 50) + '%';
            box.style.top = (layer.y || 50) + '%';
            box.style.transform = 'translate(-50%, -50%)';
            box.style.zIndex = layer.zIndex || 1;

            if (layer.type === 'calories') {
                var card = document.createElement('div');
                card.className = 'calorie-nutrition-card' + (layer.theme ? ' theme-' + layer.theme : '');
                card.innerHTML =
                    '<div class="calorie-header">' +
                        (layer.showFlame !== false ? '<div class="calorie-flame-icon">🔥</div>' : '') +
                        '<div class="calorie-amount-wrap">' +
                            '<div><span class="calorie-number">' + (layer.calories || 450) + '</span><span class="calorie-unit">kcal</span></div>' +
                            '<div class="calorie-subtitle">' + (layer.subtitle || 'Per Serving') + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="calorie-macros-row">' +
                        '<span class="macro-chip">P: ' + (layer.protein || '24g') + '</span>' +
                        '<span class="macro-chip">C: ' + (layer.carbs || '45g') + '</span>' +
                        '<span class="macro-chip">F: ' + (layer.fat || '12g') + '</span>' +
                    '</div>';
                box.appendChild(card);
            } else if (layer.type === 'text') {
                var txt = document.createElement('div');
                txt.className = 'stage-text-element';
                txt.textContent = layer.text || '';
                txt.style.fontSize = (layer.fontSize || 24) + 'px';
                txt.style.color = layer.color || '#fff';
                txt.style.background = layer.bgColor || 'rgba(15, 23, 42, 0.85)';
                txt.style.padding = '6px 14px';
                txt.style.borderRadius = '8px';
                box.appendChild(txt);
            } else if (layer.type === 'logo' || layer.type === 'image') {
                var baseW = layer.type === 'logo' ? 120 : 160;
                var calcW = Math.round(baseW * ((layer.scale || 100) / 100));
                box.style.width = (layer.widthPx || calcW) + 'px';
                var img = document.createElement('img');
                img.src = layer.url || '';
                img.style.width = '100%';
                img.style.height = 'auto';
                img.style.display = 'block';
                img.style.opacity = (layer.opacity || 100) / 100;
                box.appendChild(img);
            }

            bOverlays.appendChild(box);
        });

        bModal.style.display = 'flex';
    };

    window.closeBroadcastModal = function () {
        var bModal = document.getElementById('broadcast-preview-modal');
        var bVideo = document.getElementById('broadcast-video');
        if (bVideo) {
            bVideo.pause();
            bVideo.ontimeupdate = null;
        }
        if (bModal) bModal.style.display = 'none';
    };

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var bModal = document.getElementById('broadcast-preview-modal');
        if (bModal && bModal.style.display !== 'none' && bModal.style.display !== '') {
            window.closeBroadcastModal();
        }
    });

    // Auto-init on page load if standalone form exists
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('media-studio-form');
        if (form && !studioInstance) {
            studioInstance = MediaStudioController();
        }
    });
})();
