@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    {{-- 1. Beginning section kept as requested --}}
    <div class="cards">
        <a href="{{ route('zones.index') }}" class="stat stat-link" title="View Zones">
            <span>Zones</span>
            <strong>{{ $cards['zones'] }}</strong>
        </a>
        <a href="{{ route('branches.index') }}" class="stat stat-link" title="View Branches">
            <span>Branches</span>
            <strong>{{ $cards['branches'] }}</strong>
        </a>
        <a href="{{ route('screens.index') }}" class="stat stat-link" title="View All Displays">
            <span>Displays</span>
            <strong>{{ $cards['screens'] }}</strong>
        </a>
        <a href="{{ route('screens.index', ['connection' => 'online']) }}" class="stat stat-link" title="View Online Screens">
            <span>Online</span>
            <strong style="color: #059669;">{{ $cards['online'] }}</strong>
        </a>
        <a href="{{ route('screens.index', ['connection' => 'offline']) }}" class="stat stat-link" title="View Offline Screens">
            <span>Offline</span>
            <strong style="color: #dc2626;">{{ $cards['offline'] }}</strong>
        </a>
        <a href="{{ route('media.index') }}" class="stat stat-link" title="View Media Library">
            <span>Media</span>
            <strong>{{ $cards['media'] }}</strong>
        </a>
    </div>



    <div class="zt-dashboard-grid" style="display: grid; grid-template-columns: 360px 1fr 1fr; gap: 20px; margin-bottom: 24px;">
        {{-- Card 1: Display Status Donut Gauges (Screenshot 4 top left) --}}
        <div class="zt-status-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div class="zt-status-header">
                <h3>Display Status</h3>
                <span class="zt-total-display-tag">Total Display <strong>{{ $displayStats['total'] }}</strong></span>
            </div>
            <div class="zt-donuts-wrap" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: center;">
                {{-- Live Status Donut --}}
                <div class="zt-donut-col" style="display: flex; flex-direction: column; align-items: center; text-align: center; position: relative;">
                    <div class="zt-donut-title zt-donut-title-live" style="font-size: 15px; font-weight: 600; color: #059669; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><circle cx="12" cy="20" r="1"/></svg>
                        Live Status
                    </div>
                    <div class="zt-donut-chart" style="position: relative; width: 124px; height: 124px; margin: 0 auto 12px;">
                        <svg class="zt-donut-svg" viewBox="0 0 120 120" width="124" height="124" style="width: 124px; height: 124px; transform: rotate(-90deg); display: block;">
                            <circle class="zt-donut-bg" cx="60" cy="60" r="50" fill="none" stroke="#f1f5f9" stroke-width="9"/>
                            @php
                                $circumference = 314.16;
                                $liveDash = ($displayStats['live_percentage'] / 100) * $circumference;
                            @endphp
                            <circle class="zt-donut-val zt-donut-val-live" cx="60" cy="60" r="50" fill="none" stroke="#059669" stroke-width="9" stroke-linecap="round" stroke-dasharray="{{ $liveDash }} {{ $circumference }}"/>
                        </svg>
                        <div class="zt-donut-center" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                            <div class="zt-donut-percent" style="font-size: 24px; font-weight: 500; color: #0f172a; line-height: 1.1;">{{ $displayStats['live_percentage'] }}%</div>
                            <div class="zt-donut-sub" style="font-size: 13px; font-weight: 500; color: #475569; text-transform: capitalize;">Live</div>
                        </div>
                    </div>
                    <div class="zt-legend-total" style="font-size: 13px; color: #334155; font-weight: 500; margin-bottom: 6px;">Total: {{ $displayStats['total'] }}</div>
                    <div class="zt-donut-legend">
                        <div class="zt-legend-item ok">
                            <span>Live</span>
                            <strong style="color: #059669;">{{ $displayStats['live'] }}</strong>
                        </div>
                        <div class="zt-legend-item warn">
                            <span>Not Live</span>
                            <strong>{{ $displayStats['not_live'] }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Publish Status Donut --}}
                <div class="zt-donut-col" style="display: flex; flex-direction: column; align-items: center; text-align: center; position: relative;">
                    <div class="zt-donut-title zt-donut-title-pub" style="font-size: 15px; font-weight: 600; color: #0f766e; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                        Publish Status
                    </div>
                    <div class="zt-donut-chart" style="position: relative; width: 124px; height: 124px; margin: 0 auto 12px;">
                        <svg class="zt-donut-svg" viewBox="0 0 120 120" width="124" height="124" style="width: 124px; height: 124px; transform: rotate(-90deg); display: block;">
                            <circle class="zt-donut-bg" cx="60" cy="60" r="50" fill="none" stroke="#f1f5f9" stroke-width="9"/>
                            @php
                                $pubDash = ($displayStats['publish_percentage'] / 100) * $circumference;
                            @endphp
                            <circle class="zt-donut-val zt-donut-val-pub" cx="60" cy="60" r="50" fill="none" stroke="#0f766e" stroke-width="9" stroke-linecap="round" stroke-dasharray="{{ $pubDash }} {{ $circumference }}"/>
                        </svg>
                        <div class="zt-donut-center" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                            <div class="zt-donut-percent" style="font-size: 24px; font-weight: 500; color: #0f172a; line-height: 1.1;">{{ $displayStats['publish_percentage'] }}%</div>
                            <div class="zt-donut-sub" style="font-size: 13px; font-weight: 500; color: #475569; text-transform: capitalize;">Publish</div>
                        </div>
                    </div>
                    <div class="zt-legend-total" style="font-size: 13px; color: #334155; font-weight: 500; margin-bottom: 6px;">Total: {{ $displayStats['total'] }}</div>
                    <div class="zt-donut-legend">
                        <div class="zt-legend-item ok">
                            <span>Published</span>
                            <strong style="color: #0f766e;">{{ $displayStats['published'] }}</strong>
                        </div>
                        <div class="zt-legend-item warn">
                            <span>Not Published</span>
                            <strong>{{ $displayStats['not_published'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Displays List Widget (Screenshot 4 middle column) --}}
        <div class="zt-displays-widget" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
            <div class="zt-widget-head">
                <a href="{{ route('screens.index') }}" style="text-decoration: none; color: inherit;">
                    <h3>Displays</h3>
                </a>
                <a href="{{ route('screens.index') }}" style="font-size: 14px; color: #059669; text-decoration: none; font-weight: 600;">View all</a>
            </div>
            <div class="zt-displays-scroll">
                @forelse ($displayList as $item)
                    @php
                        $pillColor = match (true) {
                            str_contains($item['now_playing'], 'SWEET') => 'zt-pill-yellow',
                            str_contains($item['now_playing'], 'POR') || str_contains($item['now_playing'], 'AD') => 'zt-pill-orange',
                            str_contains($item['now_playing'], 'Default') => 'zt-pill-blue',
                            $item['now_playing'] === 'Unavailable' || $item['now_playing'] === 'No content' => 'zt-pill-gray',
                            default => 'zt-pill-green',
                        };
                    @endphp
                    <a href="{{ route('screens.show', $item['screen']) }}" class="zt-display-row" title="{{ $item['screen_name'] }}">
                        <div class="zt-display-info">
                            <div class="zt-display-name">{{ $item['screen_code'] }}</div>
                            <div class="zt-display-meta">Zone: {{ $item['zone_name'] ?? '—' }} · {{ $item['branch_name'] }}</div>
                        </div>
                        <span class="zt-pill {{ $pillColor }}" style="max-width: 140px; overflow: hidden; text-overflow: ellipsis;">
                            {{ $item['now_playing'] }}
                        </span>
                        @if ($item['is_online'])
                            <span title="Live" style="color: #15803d; font-size: 13px;">📶</span>
                        @else
                            <span title="{{ $item['live_label'] }}" style="color: #dc2626; font-size: 11px;">●</span>
                        @endif
                    </a>
                @empty
                    <div class="empty">No displays registered yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Card 3: Real Interactive Google Map (Screenshot 4 right column) --}}
        <div class="zt-map-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
            <div class="zt-map-header">
                <span style="font-weight: 600; font-size: 15px; color: #1e293b; display: flex; align-items: center; gap: 6px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2"><polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"/><line x1="8" y1="2" x2="8" y2="18"/><line x1="16" y1="6" x2="16" y2="22"/></svg>
                    Branch & Zone Display Map
                </span>
                <div class="zt-map-toggle">
                    <button class="zt-map-btn active" id="btn-gmap-roadmap" type="button">Map</button>
                    <button class="zt-map-btn" id="btn-gmap-satellite" type="button">Satellite</button>
                </div>
            </div>
            <div class="zt-map-body" style="height: 310px; position: relative;">
                <iframe 
                    id="gmap-embed-frame"
                    class="zt-map-iframe"
                    data-src="https://maps.google.com/maps?ll=11.9,77.3&z=8&t=m&output=embed"
                    src="about:blank"
                    title="Branch and zone map"
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </div>

    {{-- 3. Bottom Row: Playlists, Media, Schedules (Screenshot 4 bottom widgets) --}}
    <div class="zt-summary-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
        {{-- Playlists Widget --}}
        <div class="zt-summary-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
            <div class="zt-summary-head">
                <a href="{{ route('playlists.index') }}" class="zt-summary-title">
                    <span>Playlists</span>
                </a>
                <span class="zt-count-badge">
                    {{ $cards['playlists'] }}
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg>
                </span>
            </div>
            <div class="zt-summary-list">
                @forelse ($playlists as $pl)
                    <a href="{{ route('playlists.show', $pl) }}" class="zt-summary-item">
                        <div class="zt-summary-item-left">
                            <span style="color: #059669; font-size: 15px;">▶</span>
                            <div>
                                <div class="zt-item-name">{{ $pl->name }}</div>
                                <div class="zt-item-sub">{{ $pl->items_count }} media items · {{ $pl->assignments_count }} displays</div>
                            </div>
                        </div>
                        <span style="font-size: 13px; color: #64748b; font-weight: 600;">{{ $pl->updated_at?->diffForHumans() }}</span>
                    </a>
                @empty
                    <div class="empty">No playlists created yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Media Widget --}}
        <div class="zt-summary-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
            <div class="zt-summary-head">
                <a href="{{ route('media.index') }}" class="zt-summary-title">
                    <span>Media</span>
                </a>
                <span class="zt-count-badge">
                    {{ $cards['media'] }}
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                </span>
            </div>
            <div class="zt-summary-list">
                @forelse ($mediaItems as $media)
                    @php
                        $mediaUrl = $media->playbackUrl();
                        $thumbUrl = $media->isImage() ? $media->previewUrl() : $mediaUrl;
                        $isImg = $media->isImage();
                        $isVideo = $media->isVideo();
                    @endphp
                    <div class="zt-summary-item" style="cursor: pointer;" onclick="window.location='{{ route('media.show', $media) }}'">
                        <div class="zt-summary-item-left" style="align-items: center; gap: 10px;">
                            <div class="zt-media-thumb" style="width: 38px; height: 38px; border-radius: 6px; overflow: hidden; background: #0f172a; display: flex; align-items: center; justify-content: center; flex-shrink: 0; position: relative;">
                                @if ($isImg)
                                    <img src="{{ $thumbUrl }}" alt="{{ $media->name }}" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" decoding="async" onerror="this.parentElement.innerHTML='🖼️'">
                                @elseif ($isVideo)
                                    <span style="color: #fff; font-size: 12px;">▶</span>
                                @else
                                    <span>📁</span>
                                @endif
                            </div>
                            <div style="min-width: 0;">
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <div class="zt-item-name" title="{{ $media->name }}">{{ $media->name }}</div>
                                    <button type="button" class="zt-pill zt-pill-blue" onclick="event.stopPropagation(); openDashboardMediaPreview('{{ $mediaUrl }}', '{{ $media->type }}', '{{ addslashes($media->name) }}')" style="border: none; cursor: pointer; padding: 2px 7px; font-size: 10.5px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;" title="Preview {{ $media->name }}">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        Preview
                                    </button>
                                </div>
                                <div class="zt-item-sub">{{ strtoupper($media->type) }} · {{ number_format($media->file_size / (1024 * 1024), 1) }} MB</div>
                            </div>
                        </div>
                        <span style="font-size: 11px; color: #94a3b8; flex-shrink: 0;">{{ $media->updated_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <div class="empty">No media uploaded yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Schedules Widget --}}
        <div class="zt-summary-card" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column;">
            <div class="zt-summary-head">
                <a href="{{ route('schedules.index') }}" class="zt-summary-title">
                    <span>Schedules</span>
                </a>
                <span class="zt-count-badge">
                    {{ $cards['schedules'] }}
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
            </div>
            <div class="zt-summary-list">
                @forelse ($schedules as $sched)
                    <a href="{{ route('schedules.index') }}" class="zt-summary-item">
                        <div class="zt-summary-item-left">
                            <span style="color: #d97706; font-size: 14px;">📅</span>
                            <div>
                                <div class="zt-item-name">{{ $sched->name }}</div>
                                <div class="zt-item-sub">
                                    {{ $sched->start_time ? substr($sched->start_time, 0, 5) : '00:00' }} - {{ $sched->end_time ? substr($sched->end_time, 0, 5) : '23:59' }}
                                    @if ($sched->screenAssignment?->screen)
                                        · {{ $sched->screenAssignment->screen->screen_code }}
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="badge badge-active">Active</span>
                    </a>
                @empty
                    <div class="empty">No active schedules configured.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Dashboard Media Preview Modal --}}
    <div id="dash-media-modal" class="zt-modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.85); z-index: 99999; align-items: center; justify-content: center;">
        <div style="background: #0f172a; border-radius: 12px; width: 90%; max-width: 800px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.5); display: flex; flex-direction: column;">
            <div style="padding: 12px 18px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155;">
                <span id="dash-modal-title" style="color: #f8fafc; font-weight: 700; font-size: 15px;">Media Preview</span>
                <button type="button" onclick="closeDashboardMediaPreview()" style="background: none; border: none; color: #94a3b8; font-size: 20px; cursor: pointer;">&times;</button>
            </div>
            <div style="padding: 16px; display: flex; align-items: center; justify-content: center; background: #020617; min-height: 380px;">
                <img id="dash-modal-img" src="" alt="Preview" style="max-width: 100%; max-height: 480px; object-fit: contain; display: none; border-radius: 6px;">
                <video id="dash-modal-video" src="" controls autoplay playsinline style="max-width: 100%; max-height: 480px; display: none; border-radius: 6px;"></video>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var gmapFrame = document.getElementById('gmap-embed-frame');
    var btnMap = document.getElementById('btn-gmap-roadmap');
    var btnSat = document.getElementById('btn-gmap-satellite');

    if (gmapFrame && gmapFrame.getAttribute('data-src')) {
        window.addEventListener('load', function () {
            window.setTimeout(function () {
                if (gmapFrame.getAttribute('src') === 'about:blank') {
                    gmapFrame.src = gmapFrame.getAttribute('data-src');
                }
            }, 600);
        });
    }

    if (btnMap && btnSat && gmapFrame) {
        btnMap.addEventListener('click', function () {
            btnMap.classList.add('active');
            btnSat.classList.remove('active');
            gmapFrame.src = "https://maps.google.com/maps?ll=11.9,77.3&z=8&t=m&output=embed";
        });
        btnSat.addEventListener('click', function () {
            btnSat.classList.add('active');
            btnMap.classList.remove('active');
            gmapFrame.src = "https://maps.google.com/maps?ll=11.9,77.3&z=8&t=k&output=embed";
        });
    }
});

function openDashboardMediaPreview(url, type, name) {
    var modal = document.getElementById('dash-media-modal');
    var title = document.getElementById('dash-modal-title');
    var img = document.getElementById('dash-modal-img');
    var video = document.getElementById('dash-modal-video');

    title.textContent = name + ' (' + (type ? type.toUpperCase() : 'MEDIA') + ')';

    if (type === 'video') {
        img.style.display = 'none';
        video.style.display = 'block';
        video.src = url;
        video.play().catch(function () {});
    } else {
        video.pause();
        video.style.display = 'none';
        img.style.display = 'block';
        img.src = url;
    }

    modal.style.display = 'flex';
}

function closeDashboardMediaPreview() {
    var modal = document.getElementById('dash-media-modal');
    var video = document.getElementById('dash-modal-video');
    if (video) video.pause();
    modal.style.display = 'none';
}
</script>
@endsection
