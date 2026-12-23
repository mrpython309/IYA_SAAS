(function () {
    var board = document.getElementById('camera-wall');
    if (!board || !window.CAMERA_WALL) {
        return;
    }

    var data = window.CAMERA_WALL;
    (data.zones || []).forEach(function (zone) {
        var el = document.createElement('div');
        el.className = 'wall-zone';
        el.style.left = (zone.x || 0) + '%';
        el.style.top = (zone.y || 0) + '%';
        el.style.width = (zone.width || 100) + '%';
        el.style.height = (zone.height || 100) + '%';
        board.appendChild(el);
        showCamera(el, zone.cameras || [], 0);
    });

    function showCamera(el, cameras, index) {
        el.innerHTML = '';
        if (!cameras.length) {
            el.innerHTML = '<div class="wall-card">No camera in this area</div>';
            return;
        }

        var camera = cameras[index % cameras.length];
        var source = (data.can_play && camera.stream_url) ? camera.stream_url : camera.snapshot_url;
        if (source) {
            var img = document.createElement('img');
            img.alt = camera.name || 'Camera';
            img.src = source;
            el.appendChild(img);
        } else {
            var card = document.createElement('div');
            card.className = 'wall-card';
            card.textContent = camera.name || 'Camera';
            el.appendChild(card);
        }

        var label = document.createElement('div');
        label.className = 'wall-label';
        label.textContent = camera.name || 'Camera';
        el.appendChild(label);

        if (cameras.length < 2) {
            return;
        }

        var left = camera.interval_seconds || 15;
        var timer = document.createElement('div');
        timer.className = 'wall-timer';
        timer.textContent = left + 's';
        el.appendChild(timer);
        var tick = setInterval(function () {
            left -= 1;
            timer.textContent = Math.max(left, 0) + 's';
            if (left <= 0) {
                clearInterval(tick);
                showCamera(el, cameras, index + 1);
            }
        }, 1000);
    }
})();
