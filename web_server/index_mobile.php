<?php
/**
 * IPTV stream browser - Mobile 4-Tab Interface
 *
 * Tabs: Countries | Channels | Player | My Chan
 * Uses the exact same backend endpoints, ./streams, ./data, and ./play files as index.php.
 */

declare(strict_types=1);

$PLAY_FILE = __DIR__ . '/play/play.txt';
$SND_FILE = __DIR__ . '/play/snd.txt';
$HDMI_FILE = __DIR__ . '/play/hdmi.txt';
$STREAMS_DIR = __DIR__ . '/streams';
$DATA_DIR = __DIR__ . '/data';
$SRC_DIR = __DIR__ . '/.iptv-src';
$DATA_SRC_DIR = __DIR__ . '/.iptv-data-src';

header('X-Content-Type-Options: nosniff');

if (isset($_GET['action']) || isset($_POST['action'])) {
    $action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');
    handle_action($action, $PLAY_FILE, $SND_FILE, $HDMI_FILE, $STREAMS_DIR, $DATA_DIR, $SRC_DIR, $DATA_SRC_DIR);
    exit;
}

$initialFiles = playlist_choices($STREAMS_DIR);
$countries = load_countries_index($DATA_DIR);
$currentPlay = is_readable($PLAY_FILE) ? trim((string) @file_get_contents($PLAY_FILE)) : '';
$sndOn = is_file($SND_FILE);
$pageViews = get_and_increment_page_views();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <title>IPTV Streams (Mobile)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Hls.js Library for m3u8 streaming -->
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1"></script>
    <!-- Google Cast SDK -->
    <script src="https://www.gstatic.com/cv/js/sender/v1/cast_sender.js?loadCastFramework=1"></script>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: #0f1419;
            color: #e7ecf1;
            -webkit-tap-highlight-color: transparent;
        }

        .mobile-shell {
            display: flex;
            flex-direction: column;
            height: 100dvh;
            width: 100vw;
        }

        /* Top Utility Bar */
        .topbar {
            background: #161d27;
            border-bottom: 1px solid #2a3544;
            padding: 8px 10px;
            flex: 0 0 auto;
        }

        /* 4-Tab Bar at the Top - Icon Only, Bright Icons */
        .nav-tabs-mobile {
            background: #121821;
            border-bottom: 1px solid #2a3544;
            display: flex;
            flex: 0 0 auto;
        }
        .nav-tabs-mobile .nav-item {
            flex: 1 1 25%;
            text-align: center;
        }
        .nav-tabs-mobile .nav-link {
            width: 100%;
            border: 0;
            border-bottom: 3px solid transparent;
            border-radius: 0;
            color: #d8e4f2;
            font-weight: 600;
            font-size: 1.3rem;
            padding: 10px 4px;
            background: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        .nav-tabs-mobile .nav-link i {
            filter: brightness(1.25);
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .nav-tabs-mobile .nav-link#countries-tab-btn i { color: #5ce1e6; }
        .nav-tabs-mobile .nav-link#channels-tab-btn i { color: #7cc4ff; }
        .nav-tabs-mobile .nav-link#player-tab-btn i { color: #6ef79e; }
        .nav-tabs-mobile .nav-link#mychan-tab-btn i { color: #ffd43b; }

        .nav-tabs-mobile .nav-link.active {
            color: #ffffff;
            background: #1b2430;
            border-bottom-color: #5b8def;
        }
        .nav-tabs-mobile .nav-link.active i {
            filter: brightness(1.5) drop-shadow(0 0 6px rgba(255, 255, 255, 0.35));
            transform: scale(1.08);
        }
        .nav-tabs-mobile .badge {
            font-size: 0.72rem;
            vertical-align: middle;
        }

        /* Tab Content Area */
        .tab-content-mobile {
            flex: 1 1 auto;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        .tab-pane {
            height: 100%;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        .tab-pane.active {
            display: flex;
            flex-direction: column;
        }

        /* Form Inputs */
        .form-control {
            background: #0f1419;
            color: #e7ecf1;
            border-color: #3a4656;
        }
        .form-control:focus {
            background: #0f1419;
            color: #e7ecf1;
            border-color: #5b8def;
            box-shadow: 0 0 0 .2rem rgba(91, 141, 239, .2);
        }

        /* Dark red global channel search box in Countries tab */
        .input-dark-red {
            background-color: #4a1218 !important;
            border-color: #7c232d !important;
            color: #fff !important;
        }
        .input-dark-red::placeholder {
            color: #d9a3a8 !important;
        }
        .input-dark-red:focus {
            background-color: #5a161e !important;
            border-color: #b0303e !important;
            box-shadow: 0 0 0 .2rem rgba(176, 48, 62, .3) !important;
        }

        /* Sticky Search Headers inside Tabs */
        .sticky-filter-bar {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #161d27;
            padding: 10px;
            border-bottom: 1px solid #2a3544;
        }

        /* Country List Items */
        .country-item {
            background: #121821;
            color: #e7ecf1;
            border: 0;
            border-bottom: 1px solid #222c3a;
            padding: 13px 14px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-align: left;
            width: 100%;
        }
        .country-item:active, .country-item.active {
            background: #1d3557;
            color: #fff;
        }

        /* Channel Cards */
        .channel-card {
            background: #141b24;
            border-bottom: 1px solid #263140;
            padding: 12px;
        }
        .channel-card.playing {
            background: #183324;
            border-left: 4px solid #28a745;
        }
        .channel-title {
            font-weight: 600;
            font-size: 0.98rem;
            color: #fff;
            word-break: break-word;
        }
        .genre-badge {
            font-size: 0.72rem;
            background: #2a3d55;
            color: #c9dbf0;
        }
        .country-pill {
            font-size: 0.7rem;
            background: #25303d;
            color: #b8c7d9;
        }
        .stream-url-mobile {
            font-size: 0.72rem;
            color: #8899a6;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 3px;
            margin-bottom: 8px;
        }

        /* Action Button Row inside Channel Cards */
        .channel-actions {
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .channel-actions .btn-play {
            flex: 0 0 23%;
            max-width: 25%;
            padding-left: 4px;
            padding-right: 4px;
            white-space: nowrap;
        }
        .channel-actions .btn-book,
        .channel-actions .btn-del-mychan,
        .channel-actions .btn-hdmi,
        .channel-actions .btn-cast {
            flex: 1 1 0;
            padding-left: 4px;
            padding-right: 4px;
            white-space: nowrap;
            font-size: 0.78rem;
        }

        /* SND Toggle */
        .snd-toggle {
            position: relative;
            display: inline-flex;
            align-items: center;
            margin: 0;
            cursor: pointer;
            user-select: none;
        }
        .snd-toggle input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .snd-toggle .snd-off { display: inline; }
        .snd-toggle .snd-on { display: none; }
        .snd-toggle:has(input:checked) {
            color: #212529;
            background-color: #ffc107;
            border-color: #ffc107;
        }
        .snd-toggle:has(input:checked) .snd-off { display: none; }
        .snd-toggle:has(input:checked) .snd-on { display: inline; }

        /* Player Tab */
        #tab-player {
            background: #05070a;
        }
        .video-wrapper {
            flex: 1 1 auto;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 220px;
            position: relative;
        }
        #video-player {
            width: 100%;
            height: 100%;
            max-height: 60vh;
            object-fit: contain;
            background: #000;
        }
        .player-details {
            background: #161d27;
            border-top: 1px solid #2a3544;
            padding: 10px 12px;
            flex: 0 0 auto;
        }
        .player-cmd {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.72rem;
            color: #cfe0f5;
            background: #0f1419;
        }
        .status-strip {
            font-size: 0.75rem;
            color: #9aa8b7;
            word-break: break-all;
        }
        .page-status-bar {
            background: #0a0e14;
            border-top: 1px solid #2a3544;
            color: #9aa8b7;
            font-size: 0.75rem;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex: 0 0 auto;
        }
        .page-status-bar a {
            color: #5b8def;
            text-decoration: none;
            word-break: break-all;
        }
        .page-status-bar a:hover { text-decoration: underline; }

        /* Search progress overlay */
        .search-overlay {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(8, 12, 18, 0.72);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .search-overlay-card {
            background: #161d27;
            border: 1px solid #2a3544;
            border-radius: 12px;
            padding: 22px 20px;
            width: min(92vw, 340px);
            text-align: center;
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.45);
        }
        .search-overlay-card .spinner-border {
            width: 2.4rem;
            height: 2.4rem;
            color: #5b8def;
        }
        .search-overlay-title {
            font-weight: 600;
            color: #fff;
            margin: 12px 0 6px;
        }
        .search-overlay-progress {
            color: #9aa8b7;
            font-size: 0.85rem;
            margin-bottom: 14px;
            word-break: break-word;
        }

        /* Global wait cursor state */
        body.searching-wait,
        body.searching-wait * {
            cursor: wait !important;
        }
    </style>
</head>
<body>
<div class="mobile-shell">

    <!-- TOP CONTROL BAR -->
    <div class="topbar d-flex align-items-center gap-2">
        <button id="btn-stop" type="button" class="btn btn-danger btn-sm flex-shrink-0">
            <i class="bi bi-stop-fill"></i> STOP
        </button>

        <label class="snd-toggle btn btn-outline-warning btn-sm flex-shrink-0" for="chk-snd" title="HDMI/Speakers">
            <input id="chk-snd" type="checkbox"<?php echo $sndOn ? ' checked' : ''; ?>>
            <span>
                <i class="bi bi-volume-mute snd-off"></i>
                <i class="bi bi-volume-up-fill snd-on"></i> HDMI/D
            </span>
        </label>

        <!-- Compact Cast Control -->
        <div class="input-group input-group-sm flex-grow-1" style="min-width: 0;">
            <button id="btn-find-cast" type="button" class="btn btn-info text-white flex-shrink-0">
                <i class="bi bi-cast"></i>
            </button>
            <input id="cast-discovery" type="text" class="form-control" placeholder="Cast..." readonly>
        </div>

        <span class="badge bg-secondary font-monospace flex-shrink-0" title="Visits">
            <?php echo $pageViews; ?>
        </span>
    </div>

    <!-- 4 TOP TABS (ICON-ONLY, BRIGHT ICONS) -->
    <ul class="nav nav-tabs-mobile" id="mobileTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="countries-tab-btn" data-bs-toggle="tab" data-bs-target="#tab-countries" type="button" role="tab" title="Countries" aria-label="Countries">
                <i class="bi bi-globe2"></i>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="channels-tab-btn" data-bs-toggle="tab" data-bs-target="#tab-channels" type="button" role="tab" title="Channels" aria-label="Channels">
                <i class="bi bi-list-ul"></i>
                <span id="channel-count-badge" class="badge bg-secondary">0</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="player-tab-btn" data-bs-toggle="tab" data-bs-target="#tab-player" type="button" role="tab" title="Player" aria-label="Player">
                <i class="bi bi-play-circle-fill"></i>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="mychan-tab-btn" data-bs-toggle="tab" data-bs-target="#tab-mychan" type="button" role="tab" title="My Chan" aria-label="My Chan">
                <i class="bi bi-bookmark-star-fill"></i>
                <span id="mychan-count-badge" class="badge bg-warning text-dark">0</span>
            </button>
        </li>
    </ul>

    <!-- ALERT TOAST AREA -->
    <div id="alert-box" class="alert d-none m-2 py-2 px-3 small" role="alert" style="flex: 0 0 auto;"></div>

    <!-- TAB PANES -->
    <div class="tab-content tab-content-mobile" id="mobileTabsContent">

        <!-- TAB 1: COUNTRIES -->
        <div class="tab-pane fade show active" id="tab-countries" role="tabpanel">
            <div class="sticky-filter-bar">
                <!-- Filter country list -->
                <div class="d-flex gap-2 mb-2">
                    <input id="search_cntry" type="search" class="form-control form-control-sm" placeholder="Filter countries..." autocomplete="off">
                    <button id="btn-reset-countries" type="button" class="btn btn-outline-secondary btn-sm flex-shrink-0">Reset</button>
                </div>
                <!-- Second entry field (dark red) + Find chan button (>= 3 chars) -->
                <div class="d-flex gap-2">
                    <input id="find-all-chan-input" type="search" class="form-control form-control-sm input-dark-red" placeholder="Find channel name in all countries (min 3 chars)..." autocomplete="off">
                    <button id="btn-find-all-chan" type="button" class="btn btn-danger btn-sm flex-shrink-0" disabled>
                        <span id="find-chan-icon"><i class="bi bi-search"></i></span> Find chan
                    </button>
                </div>
            </div>
            <div id="countries-list-container" class="flex-grow-1">
                <?php foreach ($initialFiles as $i => $f):
                    $cinfo = format_playlist_label($f, $countries);
                ?>
                    <button type="button"
                            class="country-item<?php echo $i === 0 ? ' active' : ''; ?>"
                            data-file="<?php echo h($f); ?>"
                            data-country-name="<?php echo h(strtolower($cinfo['name'])); ?>">
                        <span><?php echo h($cinfo['display']); ?></span>
                        <i class="bi bi-chevron-right text-secondary small"></i>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TAB 2: CHANNELS -->
        <div class="tab-pane fade" id="tab-channels" role="tabpanel">
            <div class="sticky-filter-bar">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span id="active-country-label" class="small fw-bold text-info">Select a country</span>
                    <button type="button" id="btn-back-countries" class="btn btn-link btn-sm text-secondary text-decoration-none p-0">
                        <i class="bi bi-arrow-left"></i> Change Country
                    </button>
                </div>
                <input id="channel-filter" type="search" class="form-control form-control-sm" placeholder="Filter channel by name, genre, or URL..." autocomplete="off">
            </div>
            <div id="channels-list-container" class="flex-grow-1">
                <div class="text-secondary py-5 text-center">Tap a country in the Countries tab to load channels.</div>
            </div>
        </div>

        <!-- TAB 3: PLAYER -->
        <div class="tab-pane fade" id="tab-player" role="tabpanel">
            <div class="video-wrapper">
                <video id="video-player" controls playsinline preload="none"></video>
            </div>
            <div class="player-details">
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                    <span id="player-title" class="fw-bold text-white text-truncate me-2">
                        <i class="bi bi-tv me-1"></i> Local Embedded Player
                    </span>
                    <span id="player-status" class="badge bg-secondary flex-shrink-0">Idle</span>
                </div>
                <div class="d-flex gap-2 mb-2">
                    <button id="btn-player-stop" type="button" class="btn btn-danger btn-sm flex-fill">
                        <i class="bi bi-stop-fill"></i> Stop Play
                    </button>
                    <button id="btn-player-cast" type="button" class="btn btn-info btn-sm text-white flex-fill">
                        <i class="bi bi-cast"></i> Cast
                    </button>
                </div>

                <label for="player-cmd" class="form-label small text-secondary mb-1">Command String</label>
                <input id="player-cmd" type="text" class="form-control form-control-sm player-cmd mb-2" readonly value="..." spellcheck="false">

                <div class="status-strip" id="status-line">
                    <?php if ($currentPlay !== ''): ?>
                        Last in <code>play/play.txt</code>: <code><?php echo h($currentPlay); ?></code>
                    <?php else: ?>
                        Ready.
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB 4: MY CHAN (BOOKMARKED CHANNELS) -->
        <div class="tab-pane fade" id="tab-mychan" role="tabpanel">
            <div class="sticky-filter-bar d-flex justify-content-between align-items-center">
                <span class="small fw-bold text-warning">
                    <i class="bi bi-bookmark-star-fill me-1"></i> Bookmarked Channels
                </span>
                <button type="button" id="btn-clear-mychan" class="btn btn-outline-danger btn-sm py-0 px-2">
                    Clear All
                </button>
            </div>
            <div id="mychan-list-container" class="flex-grow-1">
                <div class="text-secondary py-5 text-center">No bookmarked channels yet. Tap "Book Me" on any channel to save it here.</div>
            </div>
        </div>

    </div>

    <!-- Status bar with GitHub link -->
    <div class="page-status-bar">
        <span>IPTV Mobile</span>
        <a href="https://github.com/circinusX1/R-PI-Cast" target="_blank" rel="noopener">https://github.com/circinusX1/R-PI-Cast</a>
    </div>
</div>

<!-- Search progress overlay -->
<div id="search-overlay" class="search-overlay d-none">
    <div class="search-overlay-card">
        <div class="spinner-border" role="status" aria-hidden="true"></div>
        <div class="search-overlay-title" id="search-overlay-title">Searching…</div>
        <div class="search-overlay-progress" id="search-overlay-progress">0 / 0</div>
        <button type="button" id="btn-cancel-search" class="btn btn-outline-light btn-sm">Cancel</button>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const MY_CHAN_STORAGE_KEY = 'iptv_mobile_my_channels_v1';

let allChannels = [];
let myChannels = [];
let currentPlayingUrl = '';
let hdmiPlayingUrl = '';
let castPlayingUrl = '';
let hlsInstance = null;
let castReady = false;
let hasHdmiMarker = false;
let hasCastMarker = false;
let fullCountries = [];

$(document).ready(function() {
    loadMyChannelsFromStorage();
    renderMyChannels();

    $('#countries-list-container .country-item').each(function() {
        fullCountries.push({
            file: $(this).data('file'),
            countryName: $(this).data('country-name') || '',
            display: $(this).find('span').text().trim()
        });
    });

    setupMobileEvents();
    pollStatus();
    setInterval(pollStatus, 5000);
    initCast();

    const firstBtn = $('#countries-list-container .country-item').first();
    if (firstBtn.length) {
        loadChannels(firstBtn.data('file'), firstBtn.find('span').text().trim(), false);
    }
});

function loadMyChannelsFromStorage() {
    try {
        const raw = localStorage.getItem(MY_CHAN_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        myChannels = Array.isArray(parsed) ? parsed : [];
    } catch (e) {
        myChannels = [];
    }
    updateMyChanBadge();
}

function saveMyChannelsToStorage() {
    try {
        localStorage.setItem(MY_CHAN_STORAGE_KEY, JSON.stringify(myChannels));
    } catch (e) {
        showAlert('Browser storage quota exceeded or unavailable.', 'danger');
    }
    updateMyChanBadge();
}

function updateMyChanBadge() {
    $('#mychan-count-badge').text(myChannels.length);
}

function isChannelBookmarked(url) {
    return myChannels.some(c => c.url === url);
}

function switchTab(tabBtnSelector) {
    const el = document.querySelector(tabBtnSelector);
    if (el) {
        bootstrap.Tab.getOrCreateInstance(el).show();
    }
}

function setupMobileEvents() {
    // Tap a country -> load channels and switch to Channels tab
    $(document).on('click', '.country-item', function() {
        const file = $(this).data('file');
        const label = $(this).find('span').text().trim();
        $('.country-item').removeClass('active');
        $(this).addClass('active');
        loadChannels(file, label, true);
    });

    // Back to countries shortcut
    $('#btn-back-countries').on('click', function() {
        switchTab('#countries-tab-btn');
    });

    // Country live filter
    $('#search_cntry').on('input', function() {
        const q = $(this).val().toLowerCase().trim();
        if (!q) {
            renderCountriesList(fullCountries);
            return;
        }
        const filtered = fullCountries.filter(c =>
            c.countryName.includes(q) || c.display.toLowerCase().includes(q)
        );
        renderCountriesList(filtered);
    });

    // Reset countries
    $('#btn-reset-countries').on('click', function() {
        $('#search_cntry').val('');
        renderCountriesList(fullCountries);
    });

    // Global "Find chan" input enable/disable (>= 3 chars)
    $('#find-all-chan-input').on('input keyup change', function() {
        const q = $(this).val().trim();
        $('#btn-find-all-chan').prop('disabled', q.length < 3);
    });

    $('#find-all-chan-input').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            if ($(this).val().trim().length >= 3) {
                $('#btn-find-all-chan').click();
            }
        }
    });

    // Global "Find chan" click -> search across all countries by channel name
    $('#btn-find-all-chan').on('click', function() {
        const q = $('#find-all-chan-input').val().trim();
        if (q.length < 3) {
            showAlert('Enter at least 3 characters to search.', 'warning');
            return;
        }
        searchAllChannels(q);
    });

    // Cancel in-progress global search
    $(document).on('click', '#btn-cancel-search', function() {
        cancelSearch();
    });

    // Channel live filter (within loaded Channels tab)
    $('#channel-filter').on('input', function() {
        const q = $(this).val().toLowerCase();
        renderChannels(allChannels, q);
    });

    // Book Me button (in Channels tab)
    $(document).on('click', '.btn-book', function() {
        const url = String($(this).data('url') || '');
        const name = String($(this).data('name') || 'Unnamed Channel');
        const genre = String($(this).data('genre') || 'General');
        const country = String($(this).data('country') || '');

        if (!url) return;

        if (isChannelBookmarked(url)) {
            showAlert('Already in My Chan.', 'info');
            return;
        }

        myChannels.push({
            name: name,
            genre: genre,
            url: url,
            playlist_display: country
        });
        saveMyChannelsToStorage();
        renderMyChannels();
        renderChannels(allChannels, $('#channel-filter').val().toLowerCase());
        showAlert('Added "' + name + '" to My Chan.', 'success');
    });

    // Del Me button (in My Chan tab)
    $(document).on('click', '.btn-del-mychan', function() {
        const url = String($(this).data('url') || '');
        myChannels = myChannels.filter(c => c.url !== url);
        saveMyChannelsToStorage();
        renderMyChannels();
        renderChannels(allChannels, $('#channel-filter').val().toLowerCase());
        showAlert('Removed from My Chan.', 'info');
    });

    // Clear all in My Chan
    $('#btn-clear-mychan').on('click', function() {
        if (!myChannels.length) return;
        myChannels = [];
        saveMyChannelsToStorage();
        renderMyChannels();
        renderChannels(allChannels, $('#channel-filter').val().toLowerCase());
        showAlert('My Chan list cleared.', 'info');
    });

    // STOP button
    $('#btn-stop').on('click', function() {
        $.post('', { action: 'stop' }, function(res) {
            if (res.ok) {
                hdmiPlayingUrl = '';
                paintOutputButtons();
                showAlert('Playback stopped.', 'success');
                stopPlayer();
                pollStatus();
            } else {
                showAlert(res.error || 'Failed to stop', 'danger');
            }
        }).fail(function() {
            showAlert('Network error stopping stream', 'danger');
        });
    });

    // SND toggle
    $('#chk-snd').on('change', function() {
        const on = $(this).is(':checked') ? '1' : '0';
        $.post('', { action: 'snd', on: on }, function(res) {
            if (!res.ok) {
                showAlert('Failed to update SND toggle', 'danger');
            }
        });
    });

    // Play button -> switches to Player tab automatically
    $(document).on('click', '.btn-play', function() {
        const url = $(this).data('url');
        const name = $(this).data('name');
        const isHtml = /\.(html?|php)(\?|$)/i.test(url);

        if (isHtml) {
            window.open('play.php?url=' + encodeURIComponent(url), '_blank');
            return;
        }

        switchTab('#player-tab-btn');
        showSystemCommand(url);
        playStream(url, name);
    });

    // HDMI button
    $(document).on('click', '.btn-hdmi', function() {
        const url = $(this).data('url');
        const name = $(this).data('name') || 'stream';
        const sndOn = $('#chk-snd').is(':checked');

        if (hdmiPlayingUrl === url) {
            $.post('', { action: 'stop' }, function(res) {
                if (res.ok) {
                    hdmiPlayingUrl = '';
                    paintOutputButtons();
                    showAlert('HDMI mpv stopped.', 'success');
                    pollStatus();
                } else {
                    showAlert(res.error || 'Failed to stop HDMI', 'danger');
                }
            });
            return;
        }

        $.post('', { action: 'hdmi', url: url }, function(res) {
            if (res.ok) {
                hdmiPlayingUrl = url;
                paintOutputButtons();
                showSystemCommand(url);
                const audio = sndOn ? 'headphones (SND on)' : 'HDMI audio (SND off)';
                showAlert('HDMI mpv: ' + name + ' — ' + audio, 'success');
                pollStatus();
            } else {
                showAlert(res.error || 'Failed to send to HDMI', 'danger');
            }
        });
    });

    // CAST button
    $(document).on('click', '.btn-cast', function() {
        const url = $(this).data('url');
        const name = $(this).data('name') || 'stream';
        if (castPlayingUrl === url) {
            stopCast();
            updatePlayerCastButton(false);
            return;
        }
        startCast(url, name);
    });

    // Player tab Stop Play button
    $('#btn-player-stop').on('click', function() {
        stopPlayer();
        showAlert('Local player stopped.', 'info');
    });

    // Player tab Cast button
    $('#btn-player-cast').on('click', function() {
        if (castPlayingUrl) {
            stopCast();
            updatePlayerCastButton(false);
            return;
        }
        if (!currentPlayingUrl) {
            showAlert('Play a stream first, then cast it.', 'warning');
            return;
        }
        const title = ($('#player-title').text() || '').replace(/.*\s/, '') || 'Stream';
        startCast(currentPlayingUrl, title);
    });

    // Stop stream when leaving Player tab
    $(document).on('shown.bs.tab', '#mobileTabs button', function(e) {
        const target = $(e.target).attr('data-bs-target');
        if (target !== '#tab-player' && currentPlayingUrl) {
            stopPlayer();
        }
    });

    // Stop stream + cast when navigating away from the page
    $(window).on('beforeunload pagehide', function() {
        if (currentPlayingUrl) stopPlayer();
        if (castPlayingUrl) stopCast();
    });
}

function renderCountriesList(items) {
    const container = $('#countries-list-container');
    container.empty();
    if (!items.length) {
        container.html('<div class="text-secondary py-5 text-center">No countries found.</div>');
        return;
    }
    const activeFile = $('.country-item.active').data('file');
    const html = items.map(c => `
        <button type="button"
                class="country-item${c.file === activeFile ? ' active' : ''}"
                data-file="${escapeHtml(c.file)}"
                data-country-name="${escapeHtml(c.countryName)}">
            <span>${escapeHtml(c.display)}</span>
            <i class="bi bi-chevron-right text-secondary small"></i>
        </button>
    `).join('');
    container.html(html);
}

function loadChannels(fileName, countryLabel, autoSwitchTab = true) {
    $('#active-country-label').text(countryLabel || fileName);
    $('#channel-filter').val('');
    $('#channels-list-container').html(
        '<div class="text-secondary py-5 text-center"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading channels...</div>'
    );

    if (autoSwitchTab) {
        switchTab('#channels-tab-btn');
    }

    $.get('', { action: 'parse', file: fileName }, function(res) {
        if (res.ok) {
            allChannels = (res.channels || []).map(ch => ({
                ...ch,
                playlist_display: ch.playlist_display || countryLabel || ''
            }));
            hasHdmiMarker = !!res.has_hdmi;
            hasCastMarker = !!res.has_cast;
            $('#channel-count-badge').text(allChannels.length);
            renderChannels(allChannels, '');
        } else {
            $('#channels-list-container').html(`<div class="text-danger py-5 text-center">${escapeHtml(res.error || 'Failed to parse file')}</div>`);
            showAlert(res.error || 'Failed to parse file', 'danger');
        }
    }).fail(function() {
        $('#channels-list-container').html('<div class="text-danger py-5 text-center">Network error loading channels.</div>');
        showAlert('Network error loading channels.', 'danger');
    });
}

function setSearchWaitState(isWaiting) {
    const btn = $('#btn-find-all-chan');
    const icon = $('#find-chan-icon');
    const input = $('#find-all-chan-input');

    if (isWaiting) {
        $('body').addClass('searching-wait');
        btn.prop('disabled', true);
        input.prop('disabled', true);
        icon.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
    } else {
        $('body').removeClass('searching-wait');
        input.prop('disabled', false);
        btn.prop('disabled', input.val().trim().length < 3);
        icon.html('<i class="bi bi-search"></i>');
    }
}

let searchCancelled = false;
let searchRequests = [];

function showSearchOverlay(title, progressText) {
    $('#search-overlay-title').text(title || 'Searching…');
    $('#search-overlay-progress').text(progressText || '');
    $('#search-overlay').removeClass('d-none');
}

function updateSearchOverlay(progressText) {
    $('#search-overlay-progress').text(progressText || '');
}

function hideSearchOverlay() {
    $('#search-overlay').addClass('d-none');
}

function cancelSearch() {
    searchCancelled = true;
    searchRequests.forEach(function(req) {
        try { if (req && req.abort) req.abort(); } catch (e) {}
    });
    searchRequests = [];
    setSearchWaitState(false);
    hideSearchOverlay();
    showAlert('Search cancelled.', 'info');
}

function searchAllChannels(query) {
    const q = query.toLowerCase().trim();
    if (q.length < 3) {
        showAlert('Enter at least 3 characters to search.', 'warning');
        return;
    }
    if (!fullCountries.length) {
        showAlert('No countries available to search.', 'warning');
        return;
    }

    searchCancelled = false;
    searchRequests = [];
    setSearchWaitState(true);

    const total = fullCountries.length;
    let done = 0;
    const results = [];
    let hadError = false;

    showSearchOverlay('Searching for "' + query + '"', '0 / ' + total + ' countries');

    fullCountries.forEach(function(country) {
        const req = $.get('', { action: 'parse', file: country.file })
            .done(function(res) {
                if (searchCancelled) return;
                if (res && res.ok && Array.isArray(res.channels)) {
                    res.channels.forEach(function(ch) {
                        const name = (ch.name || '').toLowerCase();
                        if (name.indexOf(q) !== -1) {
                            ch.playlist_display = country.display || country.file;
                            ch.playlist_file = country.file;
                            results.push(ch);
                        }
                    });
                }
            })
            .fail(function() {
                if (!searchCancelled) hadError = true;
            })
            .always(function() {
                if (searchCancelled) return;
                done++;
                updateSearchOverlay(done + ' / ' + total + ' countries  ·  ' + results.length + ' found');
                if (done === total) {
                    setSearchWaitState(false);
                    hideSearchOverlay();
                    if (results.length === 0) {
                        const msg = hadError
                            ? 'No channels found (some countries could not be loaded).'
                            : 'No channels found matching "' + query + '" in any country.';
                        showAlert(msg, 'warning');
                        return;
                    }
                    allChannels = results;
                    $('#channel-count-badge').text(allChannels.length);
                    $('#active-country-label').text('Search: "' + query + '"');
                    $('#channel-filter').val('');
                    renderChannels(allChannels, '');
                    switchTab('#channels-tab-btn');
                    showAlert('Found ' + allChannels.length + ' channels matching "' + query + '".', 'success');
                }
            });
        searchRequests.push(req);
    });
}

function renderChannels(channels, filterQuery) {
    const container = $('#channels-list-container');
    container.empty();

    const filtered = channels.filter(ch => {
        if (!filterQuery) return true;
        const name = (ch.name || '').toLowerCase();
        const genre = (ch.genre || '').toLowerCase();
        const url = (ch.url || '').toLowerCase();
        const country = (ch.playlist_display || '').toLowerCase();
        return name.includes(filterQuery) || genre.includes(filterQuery) || url.includes(filterQuery) || country.includes(filterQuery);
    });

    if (filtered.length === 0) {
        container.html('<div class="text-secondary py-5 text-center">No channels match your filter.</div>');
        return;
    }

    const cards = filtered.map(ch => {
        const rawName = ch.name || 'Unnamed Channel';
        const rawGenre = ch.genre || ch.group || 'General';
        const rawUrl = ch.url || '';
        const rawCountry = ch.playlist_display || '';

        const name = escapeHtml(rawName);
        const genre = escapeHtml(rawGenre);
        const url = escapeHtml(rawUrl);
        const countryBadge = rawCountry ? `<span class="badge country-pill me-1">${escapeHtml(rawCountry)}</span>` : '';

        const isPlaying = rawUrl === currentPlayingUrl;
        const isBookmarked = isChannelBookmarked(rawUrl);
        const isHtml = /\.(html?|php)(\?|$)/i.test(rawUrl);

        const disableHdmi = (hasHdmiMarker || isHtml) ? 'disabled' : '';
        const disableCast = (hasCastMarker || isHtml) ? 'disabled' : '';

        return `
            <div class="channel-card ${isPlaying ? 'playing' : ''}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="channel-title">${countryBadge}${name}</div>
                    <span class="badge genre-badge flex-shrink-0">${genre}</span>
                </div>
                <div class="stream-url-mobile font-monospace">${url}</div>
                <div class="channel-actions">
                    <button type="button" class="btn btn-sm btn-primary btn-play" data-url="${url}" data-name="${name}">
                        <i class="bi bi-play-fill"></i> Play
                    </button>
                    <button type="button"
                            class="btn btn-sm ${isBookmarked ? 'btn-warning text-dark' : 'btn-outline-warning'} btn-book"
                            data-url="${url}"
                            data-name="${name}"
                            data-genre="${genre}"
                            data-country="${escapeHtml(rawCountry)}">
                        ${isBookmarked ? 'Booked' : 'Book Me'}
                    </button>
                    <button type="button" class="btn btn-sm ${hdmiPlayingUrl === rawUrl ? 'btn-success' : 'btn-outline-primary'} btn-hdmi" data-url="${url}" data-name="${name}" ${disableHdmi}>
                        HDMI
                    </button>
                    <button type="button" class="btn btn-sm ${castPlayingUrl === rawUrl ? 'btn-success' : 'btn-outline-primary'} btn-cast" data-url="${url}" data-name="${name}" ${disableCast}>
                        CAST
                    </button>
                </div>
            </div>
        `;
    });

    container.html(cards.join(''));
}

function renderMyChannels() {
    const container = $('#mychan-list-container');
    container.empty();

    if (!myChannels.length) {
        container.html('<div class="text-secondary py-5 text-center">No bookmarked channels yet. Tap "Book Me" on any channel to save it here.</div>');
        return;
    }

    const cards = myChannels.map(ch => {
        const rawName = ch.name || 'Unnamed Channel';
        const rawGenre = ch.genre || 'General';
        const rawUrl = ch.url || '';
        const rawCountry = ch.playlist_display || '';

        const name = escapeHtml(rawName);
        const genre = escapeHtml(rawGenre);
        const url = escapeHtml(rawUrl);
        const countryBadge = rawCountry ? `<span class="badge country-pill me-1">${escapeHtml(rawCountry)}</span>` : '';

        const isPlaying = rawUrl === currentPlayingUrl;
        const isHtml = /\.(html?|php)(\?|$)/i.test(rawUrl);

        const disableHdmi = (hasHdmiMarker || isHtml) ? 'disabled' : '';
        const disableCast = (hasCastMarker || isHtml) ? 'disabled' : '';

        return `
            <div class="channel-card ${isPlaying ? 'playing' : ''}">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="channel-title">${countryBadge}${name}</div>
                    <span class="badge genre-badge flex-shrink-0">${genre}</span>
                </div>
                <div class="stream-url-mobile font-monospace">${url}</div>
                <div class="channel-actions">
                    <button type="button" class="btn btn-sm btn-primary btn-play" data-url="${url}" data-name="${name}">
                        <i class="bi bi-play-fill"></i> Play
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-mychan" data-url="${url}">
                        Del Me
                    </button>
                    <button type="button" class="btn btn-sm ${hdmiPlayingUrl === rawUrl ? 'btn-success' : 'btn-outline-primary'} btn-hdmi" data-url="${url}" data-name="${name}" ${disableHdmi}>
                        HDMI
                    </button>
                    <button type="button" class="btn btn-sm ${castPlayingUrl === rawUrl ? 'btn-success' : 'btn-outline-primary'} btn-cast" data-url="${url}" data-name="${name}" ${disableCast}>
                        CAST
                    </button>
                </div>
            </div>
        `;
    });

    container.html(cards.join(''));
}

function playStream(url, name) {
    currentPlayingUrl = url;
    showSystemCommand(url);
    $('#player-title').html(`<i class="bi bi-tv me-1"></i> ${name}`);
    $('#player-status').text('Connecting...').removeClass('bg-secondary bg-success bg-danger').addClass('bg-warning text-dark');

    $.post('', { action: 'play', url: url }, function(res) {
        if (res.ok) pollStatus();
    });

    const video = document.getElementById('video-player');
    if (hlsInstance) {
        hlsInstance.destroy();
        hlsInstance = null;
    }

    if (url.includes('.m3u8')) {
        if (Hls.isSupported()) {
            hlsInstance = new Hls();
            hlsInstance.loadSource(url);
            hlsInstance.attachMedia(video);
            hlsInstance.on(Hls.Events.MANIFEST_PARSED, function() {
                video.play().catch(() => {});
                $('#player-status').text('Playing').removeClass('bg-warning bg-secondary bg-danger').addClass('bg-success');
            });
            hlsInstance.on(Hls.Events.ERROR, function(event, data) {
                if (data.fatal) {
                    $('#player-status').text('Stream Error').removeClass('bg-warning bg-success').addClass('bg-danger');
                }
            });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = url;
            video.addEventListener('loadedmetadata', function() {
                video.play().catch(() => {});
                $('#player-status').text('Playing').removeClass('bg-warning bg-secondary bg-danger').addClass('bg-success');
            });
        }
    } else {
        video.src = url;
        video.play().catch(() => {});
        $('#player-status').text('Playing').removeClass('bg-warning bg-secondary bg-danger').addClass('bg-success');
    }

    renderChannels(allChannels, $('#channel-filter').val().toLowerCase());
    renderMyChannels();
}

function stopPlayer() {
    currentPlayingUrl = '';
    const video = document.getElementById('video-player');
    video.pause();
    video.src = '';
    if (hlsInstance) {
        hlsInstance.destroy();
        hlsInstance = null;
    }
    $('#player-title').html('<i class="bi bi-tv me-1"></i> Local Embedded Player');
    $('#player-status').text('Idle').removeClass('bg-success bg-warning bg-danger').addClass('bg-secondary');
    $('#player-cmd').val('');
    renderChannels(allChannels, $('#channel-filter').val().toLowerCase());
    renderMyChannels();
}

function showSystemCommand(url) {
    $('#player-cmd').val(systemCommand(url));
}

function shellQuote(value) {
    return "'" + String(value).replace(/'/g, "'\\''") + "'";
}

function systemCommand(url) {
    const sndOn = $('#chk-snd').is(':checked');
    const adev = sndOn ? 'alsa/plughw:Headphones,0' : 'alsa/plughw:vc4hdmi0,0';
    const args = [
        'mpv',
        '--ao=alsa',
        '--audio-device=' + adev,
        '--hwdec=v4l2m2m-copy',
        '--vo=gpu',
        '--gpu-context=drm',
        '--fs',
        '--cache=yes'
    ];
    if (/youtube\.com|youtu\.be|googlevideo\.com/i.test(url)) {
        args.push("--ytdl-format='bv*[height<=720][fps<=30][vcodec^=avc1]+ba/18'");
    } else {
        args.push('--hls-bitrate=3100000');
    }
    args.push('--', shellQuote(url));
    return args.join(' ');
}

function paintOutputButtons() {
    $('.btn-hdmi').each(function() {
        const on = $(this).data('url') === hdmiPlayingUrl && hdmiPlayingUrl !== '';
        $(this).toggleClass('btn-success', on).toggleClass('btn-outline-primary', !on);
    });
    $('.btn-cast').each(function() {
        const on = $(this).data('url') === castPlayingUrl && castPlayingUrl !== '';
        $(this).toggleClass('btn-success', on).toggleClass('btn-outline-primary', !on);
    });
}

function castMime(url) {
    if (/\.m3u8(\?|$)/i.test(url)) return 'application/x-mpegurl';
    if (/\.mpd(\?|$)/i.test(url)) return 'application/dash+xml';
    return 'video/mp4';
}

function initCast() {
    window.__onGCastApiAvailable = function(isAvailable) {
        if (!isAvailable || !window.cast || !cast.framework) {
            $('#cast-discovery').val('Cast unavailable');
            return;
        }
        const ctx = cast.framework.CastContext.getInstance();
        ctx.setOptions({
            receiverApplicationId: chrome.cast.media.DEFAULT_MEDIA_RECEIVER_APP_ID,
            autoJoinPolicy: chrome.cast.AutoJoinPolicy.ORIGIN_SCOPED
        });
        castReady = true;
        $('#cast-discovery').val('Cast ready');
        ctx.addEventListener(cast.framework.CastContextEventType.SESSION_STATE_CHANGED, function(ev) {
            const state = ev.sessionState;
            if (state === cast.framework.SessionState.SESSION_ENDED || state === cast.framework.SessionState.SESSION_START_FAILED) {
                castPlayingUrl = '';
                paintOutputButtons();
                updatePlayerCastButton(false);
                $('#cast-discovery').val('Disconnected');
            }
        });
    };
    $('#btn-find-cast').on('click', function() {
        if (!castReady) {
            showAlert('Chromecast sender not ready (requires HTTPS/localhost on Chrome).', 'warning');
            return;
        }
        cast.framework.CastContext.getInstance().requestSession().then(function() {
            const session = cast.framework.CastContext.getInstance().getCurrentSession();
            const dev = session && session.getCastDevice ? session.getCastDevice() : null;
            $('#cast-discovery').val(dev && dev.friendlyName ? dev.friendlyName : 'Connected');
        }).catch(function() {
            $('#cast-discovery').val('Cancelled');
        });
    });
}

function updatePlayerCastButton(isCasting) {
    const btn = $('#btn-player-cast');
    if (!btn.length) return;
    if (isCasting) {
        btn.html('<i class="bi bi-cast"></i> Stop Cast').removeClass('btn-info text-white').addClass('btn-warning text-dark');
    } else {
        btn.html('<i class="bi bi-cast"></i> Cast').removeClass('btn-warning text-dark').addClass('btn-info text-white');
    }
}

function startCast(url, name) {
    if (!castReady || !window.cast || !cast.framework) {
        showAlert('Chromecast needs Chrome on HTTPS or localhost.', 'warning');
        return;
    }
    const ctx = cast.framework.CastContext.getInstance();
    const load = function(session) {
        const mediaInfo = new chrome.cast.media.MediaInfo(url, castMime(url));
        mediaInfo.streamType = chrome.cast.media.StreamType.LIVE;
        mediaInfo.metadata = new chrome.cast.media.GenericMediaMetadata();
        mediaInfo.metadata.title = name;
        return session.loadMedia(new chrome.cast.media.LoadRequest(mediaInfo));
    };
    const after = function() {
        const session = ctx.getCurrentSession();
        if (!session) return;
        load(session).then(function() {
            castPlayingUrl = url;
            paintOutputButtons();
            updatePlayerCastButton(true);
            const dev = session.getCastDevice ? session.getCastDevice() : null;
            $('#cast-discovery').val(dev && dev.friendlyName ? dev.friendlyName : 'Casting');
            showAlert('Casting ' + name, 'success');
        }).catch(function(err) {
            showAlert('Cast failed: ' + (err && err.description ? err.description : 'load error'), 'danger');
        });
    };
    if (ctx.getCurrentSession()) {
        after();
        return;
    }
    ctx.requestSession().then(after).catch(function() {});
}

function stopCast() {
    if (!castReady || !window.cast || !cast.framework) {
        castPlayingUrl = '';
        paintOutputButtons();
        updatePlayerCastButton(false);
        return;
    }
    const session = cast.framework.CastContext.getInstance().getCurrentSession();
    if (!session) {
        castPlayingUrl = '';
        paintOutputButtons();
        updatePlayerCastButton(false);
        return;
    }
    session.endSession(true).then(function() {
        castPlayingUrl = '';
        paintOutputButtons();
        updatePlayerCastButton(false);
        $('#cast-discovery').val('Disconnected');
        showAlert('Cast stopped.', 'success');
    }).catch(function() {
        castPlayingUrl = '';
        paintOutputButtons();
        updatePlayerCastButton(false);
    });
}

function pollStatus() {
    $.get('', { action: 'status' }, function(res) {
        if (res.ok) {
            if (res.play && res.play !== 'STOP') {
                $('#status-line').html(`Last in <code>play/play.txt</code>: <code>${escapeHtml(res.play)}</code>`);
            } else {
                $('#status-line').html('Ready.');
            }
        }
    });
}

function showAlert(message, type = 'info') {
    const alertBox = $('#alert-box');
    alertBox.removeClass('d-none alert-success alert-danger alert-info alert-warning').addClass(`alert-${type}`).text(message);
    setTimeout(() => {
        alertBox.addClass('d-none');
    }, 3500);
}

function escapeHtml(str) {
    return $('<div>').text(str).html();
}
</script>
</body>
</html>
<?php

/* ============================================================================
 * BACKEND FUNCTIONS
 * ========================================================================== */

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function get_and_increment_page_views(): int
{
    $counterFile = __DIR__ . '/_x_X_x_counter.txt';
    $dir = dirname($counterFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }

    $count = 1;
    if (is_file($counterFile)) {
        $val = trim((string) @file_get_contents($counterFile));
        if (is_numeric($val)) {
            $count = ((int) $val) + 1;
        }
    }
    @file_put_contents($counterFile, (string) $count);
    @chmod($counterFile, 0666);
    return $count;
}

function write_shared_play_file(string $playFile, string $contents): bool
{
    $dir = dirname($playFile);
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0777, true)) {
            return false;
        }
    }
    @chmod($dir, 0777);
    if (@file_put_contents($playFile, $contents) === false) {
        return false;
    }
    @chmod($playFile, 0666);
    return true;
}

function json_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function load_countries_index(string $dataDir): array
{
    $countries = [];
    $csvPaths = [
        $dataDir . '/countries.csv',
        $dataDir . '/data/countries.csv',
    ];
    $used = '';
    foreach ($csvPaths as $csv) {
        if (is_file($csv) && is_readable($csv)) {
            $used = $csv;
            break;
        }
    }
    if ($used === '') {
        return $countries;
    }

    $fh = fopen($used, 'r');
    if ($fh === false) {
        return $countries;
    }
    $header = fgetcsv($fh);
    if ($header === false) {
        fclose($fh);
        return $countries;
    }
    $map = [];
    foreach ($header as $i => $col) {
        $map[strtolower(trim((string) $col))] = $i;
    }
    $nameIdx = $map['name'] ?? 0;
    $codeIdx = $map['code'] ?? 1;
    $flagIdx = $map['flag'] ?? 3;

    while (($row = fgetcsv($fh)) !== false) {
        $name = isset($row[$nameIdx]) ? trim((string) $row[$nameIdx]) : '';
        $code = isset($row[$codeIdx]) ? strtolower(trim((string) $row[$codeIdx])) : '';
        $flag = isset($row[$flagIdx]) ? trim((string) $row[$flagIdx]) : '';
        if ($code !== '') {
            $countries[$code] = [
                'name' => $name !== '' ? $name : strtoupper($code),
                'flag' => $flag !== '' ? $flag : '🏳️',
            ];
        }
    }
    fclose($fh);
    return $countries;
}

function format_playlist_label(string $filename, array $countries): array
{
    if ($filename === 'cool_tv') {
        return ['flag' => '📺', 'name' => 'Cool TV Channels', 'display' => '📺 Cool TV Channels'];
    }
    $code = strtolower(pathinfo($filename, PATHINFO_FILENAME));
    if (isset($countries[$code])) {
        $c = $countries[$code];
        return ['flag' => $c['flag'], 'name' => $c['name'], 'display' => $c['flag'] . ' ' . $c['name']];
    }
    return ['flag' => '🏳️', 'name' => strtoupper($code), 'display' => '🏳️ ' . strtoupper($code)];
}

function handle_action(
    string $action,
    string $playFile,
    string $sndFile,
    string $hdmiFile,
    string $streamsDir,
    string $dataDir,
    string $srcDir,
    string $dataSrcDir
): void {
    switch ($action) {
        case 'files':
            $files = playlist_choices($streamsDir);
            $countries = load_countries_index($dataDir);
            $out = [];
            foreach ($files as $f) {
                $info = format_playlist_label($f, $countries);
                $out[] = ['file' => $f, 'display' => $info['display'], 'name' => strtolower($info['name'])];
            }
            json_out(['ok' => true, 'files' => $out]);
            return;
        case 'parse':
            $file = basename((string) ($_GET['file'] ?? $_POST['file'] ?? ''));
            $hasHdmiMarker = is_file($streamsDir . '/_HDMI') || is_file(__DIR__ . '/_HDMI');
            $hasCastMarker = is_file($streamsDir . '/_CAST') || is_file(__DIR__ . '/_CAST');

            if ($file === 'cool_tv') {
                $csv = cool_tv_csv_path($dataDir);
                if ($csv === null) {
                    json_out(['ok' => false, 'error' => 'cool-tv-channels.csv not found in ./data'], 404);
                    return;
                }
                $channels = parse_cool_tv_csv($csv);
                json_out([
                    'ok' => true,
                    'file' => 'cool_tv',
                    'count' => count($channels),
                    'channels' => $channels,
                    'genres_loaded' => 0,
                    'has_hdmi' => $hasHdmiMarker,
                    'has_cast' => $hasCastMarker,
                ]);
                return;
            }
            if ($file === '' || !preg_match('/^[A-Za-z0-9._-]+\.(m3u|m3u8)$/i', $file)) {
                json_out(['ok' => false, 'error' => 'Invalid file name'], 400);
                return;
            }
            $path = $streamsDir . DIRECTORY_SEPARATOR . $file;
            if (!is_file($path) || !is_readable($path)) {
                json_out(['ok' => false, 'error' => 'File not found in ./streams'], 404);
                return;
            }
            $genres = load_genre_index($dataDir);
            $channels = parse_m3u($path, $genres);
            json_out([
                'ok' => true,
                'file' => $file,
                'count' => count($channels),
                'channels' => $channels,
                'genres_loaded' => $genres['count'],
                'has_hdmi' => $hasHdmiMarker,
                'has_cast' => $hasCastMarker,
            ]);
            return;
        case 'search_all':
            $q = strtolower(trim((string) ($_GET['q'] ?? $_POST['q'] ?? '')));
            $qLen = function_exists('mb_strlen') ? mb_strlen($q) : strlen($q);
            if ($qLen < 3) {
                json_out(['ok' => false, 'error' => 'Search criteria must have at least 3 characters'], 400);
                return;
            }
            @set_time_limit(120);
            @ini_set('memory_limit', '256M');
            $hasHdmiMarker = is_file($streamsDir . '/_HDMI') || is_file(__DIR__ . '/_HDMI');
            $hasCastMarker = is_file($streamsDir . '/_CAST') || is_file(__DIR__ . '/_CAST');

            $files = playlist_choices($streamsDir);
            $genres = load_genre_index($dataDir);
            $countries = load_countries_index($dataDir);
            $results = [];

            foreach ($files as $file) {
                $channels = [];
                if ($file === 'cool_tv') {
                    $csv = cool_tv_csv_path($dataDir);
                    if ($csv !== null) {
                        $channels = parse_cool_tv_csv($csv);
                    }
                } else {
                    $path = $streamsDir . DIRECTORY_SEPARATOR . $file;
                    if (is_file($path) && is_readable($path)) {
                        $channels = parse_m3u($path, $genres);
                    }
                }
                $cinfo = format_playlist_label($file, $countries);
                foreach ($channels as $ch) {
                    $name = strtolower((string) ($ch['name'] ?? ''));
                    if (strpos($name, $q) !== false) {
                        $ch['playlist_file'] = $file;
                        $ch['playlist_display'] = $cinfo['display'];
                        $results[] = $ch;
                    }
                }
                if (count($results) >= 300) {
                    break;
                }
            }
            json_out([
                'ok' => true,
                'query' => $q,
                'count' => count($results),
                'channels' => $results,
                'has_hdmi' => $hasHdmiMarker,
                'has_cast' => $hasCastMarker,
            ]);
            return;
        case 'play':
            $url = trim((string) ($_POST['url'] ?? ''));
            if (!preg_match('#^https?://#i', $url)) {
                json_out(['ok' => false, 'error' => 'URL must start with http:// or https://'], 400);
                return;
            }
            if (!write_shared_play_file($playFile, $url)) {
                json_out(['ok' => false, 'error' => 'Cannot write ' . $playFile], 500);
                return;
            }
            json_out(['ok' => true, 'written' => $url, 'file' => 'play/play.txt']);
            return;
        case 'hdmi':
            $url = trim((string) ($_POST['url'] ?? ''));
            if (!preg_match('#^https?://#i', $url)) {
                json_out(['ok' => false, 'error' => 'URL must start with http:// or https://'], 400);
                return;
            }
            if (!write_shared_play_file($playFile, $url)) {
                json_out(['ok' => false, 'error' => 'Cannot write ' . $playFile], 500);
                return;
            }
            write_shared_play_file($hdmiFile, $url);
            json_out([
                'ok' => true,
                'hdmi' => $url,
                'snd' => is_file($sndFile),
                'player' => 'mpv',
            ]);
            return;
        case 'stop':
            if (!write_shared_play_file($playFile, 'STOP')) {
                json_out(['ok' => false, 'error' => 'Cannot write ' . $playFile], 500);
                return;
            }
            if (is_file($hdmiFile)) @unlink($hdmiFile);
            json_out(['ok' => true, 'written' => 'STOP', 'file' => 'play/play.txt']);
            return;
        case 'snd':
            $on = isset($_POST['on']) ? (string) $_POST['on'] : (string) ($_GET['on'] ?? '');
            $on = in_array(strtolower($on), ['1', 'true', 'on', 'yes'], true);
            if ($on) {
                if (!write_shared_play_file($sndFile, "1\n")) {
                    json_out(['ok' => false, 'error' => 'Cannot write ' . $sndFile], 500);
                    return;
                }
                json_out(['ok' => true, 'on' => true, 'file' => 'play/snd.txt']);
                return;
            }
            if (is_file($sndFile) && !@unlink($sndFile)) {
                json_out(['ok' => false, 'error' => 'Cannot delete ' . $sndFile], 500);
                return;
            }
            json_out(['ok' => true, 'on' => false, 'file' => 'play/snd.txt']);
            return;
        case 'status':
            $current = is_readable($playFile) ? trim((string) @file_get_contents($playFile)) : '';
            json_out([
                'ok' => true,
                'play' => $current,
                'file' => $playFile,
                'snd' => is_file($sndFile),
            ]);
            return;
        default:
            json_out(['ok' => false, 'error' => 'Unknown action'], 400);
    }
}

function playlist_choices(string $streamsDir): array
{
    $files = list_stream_files($streamsDir);
    $files[] = 'cool_tv';
    return $files;
}

function cool_tv_csv_path(string $dataDir): ?string
{
    $candidates = [
        $dataDir . '/cool-tv-channels.csv',
        $dataDir . '/cool_tv_channels.csv',
        $dataDir . '/data/cool-tv-channels.csv',
        $dataDir . '/data/cool_tv_channels.csv',
    ];
    foreach ($candidates as $path) {
        if (is_file($path) && is_readable($path)) {
            return $path;
        }
    }
    return null;
}

function parse_cool_tv_csv(string $path): array
{
    $fh = fopen($path, 'r');
    if ($fh === false) return [];
    $header = fgetcsv($fh);
    if ($header === false) {
        fclose($fh);
        return [];
    }
    $map = [];
    foreach ($header as $i => $col) {
        $map[strtolower(trim((string) $col))] = $i;
    }
    $looksLikeHeader = isset($map['name']) || isset($map['categories']) || isset($map['page']);
    if (!$looksLikeHeader) {
        rewind($fh);
        $map = [];
    }
    $nameIdx = $map['name'] ?? 0;
    $genreIdx = $map['categories'] ?? 1;
    $streamIdxs = array_values(array_unique([
        $map['page'] ?? 2,
        $map['stream_embed_1'] ?? 3,
        $map['stream_embed_2'] ?? 4,
        $map['stream_embed_3'] ?? 5,
    ]));

    $out = [];
    while (($row = fgetcsv($fh)) !== false) {
        if ($row === [null] || $row === false) continue;
        $name = isset($row[$nameIdx]) ? trim((string) $row[$nameIdx]) : '';
        if ($name === '') continue;
        $genre = isset($row[$genreIdx]) ? trim((string) $row[$genreIdx]) : '';
        foreach ($streamIdxs as $idx) {
            $url = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            if ($url === '' || !preg_match('#^https?://#i', $url)) continue;
            $out[] = [
                'name' => $name,
                'tvg_id' => '',
                'channel_id' => '',
                'group' => $genre,
                'url' => $url,
                'genre' => $genre,
            ];
        }
    }
    fclose($fh);

    usort($out, static function (array $a, array $b): int {
        $ga = strtolower(trim((string) ($a['genre'] ?? '')));
        $gb = strtolower(trim((string) ($b['genre'] ?? '')));
        if ($ga === '' && $gb !== '') return 1;
        if ($gb === '' && $ga !== '') return -1;
        $g = strcasecmp($ga, $gb);
        if ($g !== 0) return $g;
        $n = strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        return $n !== 0 ? $n : strcasecmp((string) ($a['url'] ?? ''), (string) ($b['url'] ?? ''));
    });

    return $out;
}

function list_stream_files(string $dir): array
{
    $files = [];
    if (!is_dir($dir) || !is_readable($dir)) return $files;
    $dh = opendir($dir);
    if ($dh === false) return $files;
    while (($name = readdir($dh)) !== false) {
        if ($name === '.' || $name === '..') continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== 'm3u' && $ext !== 'm3u8') continue;
        if (is_file($dir . DIRECTORY_SEPARATOR . $name)) $files[] = $name;
    }
    closedir($dh);
    natcasesort($files);
    return array_values($files);
}

function parse_m3u(string $path, array $genres): array
{
    $lines = @file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) return [];
    $out = [];
    $pending = null;
    foreach ($lines as $raw) {
        $line = trim($raw);
        if ($line === '') continue;
        if (strncasecmp($line, '#EXTINF:', 8) === 0) {
            $pending = parse_extinf($line);
            continue;
        }
        if ($line[0] === '#') continue;
        if ($pending !== null && preg_match('#^https?://#i', $line)) {
            $pending['url'] = $line;
            $pending['genre'] = lookup_genre($pending, $genres);
            $out[] = $pending;
            $pending = null;
        }
    }
    usort($out, static function (array $a, array $b): int {
        $ga = strtolower(trim((string) ($a['genre'] ?? '')));
        $gb = strtolower(trim((string) ($b['genre'] ?? '')));
        if ($ga === '' && $gb !== '') return 1;
        if ($gb === '' && $ga !== '') return -1;
        $g = strcasecmp($ga, $gb);
        return $g !== 0 ? $g : strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
    });
    return $out;
}

function parse_extinf(string $line): array
{
    $tvgId = preg_match('/tvg-id="([^"]*)"/i', $line, $m) ? $m[1] : '';
    $group = preg_match('/group-title="([^"]*)"/i', $line, $m) ? $m[1] : '';
    $comma = strrpos($line, ',');
    $name = $comma !== false ? trim(substr($line, $comma + 1)) : $line;
    $at = strpos($tvgId, '@');
    $channelId = $at !== false ? substr($tvgId, 0, $at) : $tvgId;

    return [
        'name' => $name !== '' ? $name : $tvgId,
        'tvg_id' => $tvgId,
        'channel_id' => $channelId,
        'group' => $group,
        'url' => '',
        'genre' => '',
    ];
}

function load_genre_index(string $dataDir): array
{
    $byId = [];
    $byName = [];
    $csvPaths = [
        $dataDir . '/channels.csv',
        $dataDir . '/data/channels.csv',
    ];
    $used = '';
    foreach ($csvPaths as $csv) {
        if (is_file($csv) && is_readable($csv)) {
            $used = $csv;
            break;
        }
    }
    if ($used === '') return ['by_id' => $byId, 'by_name' => $byName, 'count' => 0];

    $fh = fopen($used, 'r');
    if ($fh === false) return ['by_id' => $byId, 'by_name' => $byName, 'count' => 0];
    $header = fgetcsv($fh);
    if ($header === false) {
        fclose($fh);
        return ['by_id' => $byId, 'by_name' => $byName, 'count' => 0];
    }
    $map = [];
    foreach ($header as $i => $col) {
        $map[strtolower(trim((string) $col))] = $i;
    }
    $idIdx = $map['id'] ?? 0;
    $nameIdx = $map['name'] ?? 1;
    $catIdx = $map['categories'] ?? null;
    if ($catIdx === null) {
        foreach ($map as $col => $i) {
            if (strpos($col, 'categor') !== false || $col === 'genre' || $col === 'genres') {
                $catIdx = $i;
                break;
            }
        }
    }
    while (($row = fgetcsv($fh)) !== false) {
        if (!isset($row[$idIdx])) continue;
        $id = trim((string) $row[$idIdx]);
        $name = isset($row[$nameIdx]) ? trim((string) $row[$nameIdx]) : '';
        $cat = ($catIdx !== null && isset($row[$catIdx])) ? trim((string) $row[$catIdx]) : '';
        if ($id !== '' && $cat !== '') $byId[strtolower($id)] = $cat;
        if ($name !== '' && $cat !== '') $byName[strtolower($name)] = $cat;
    }
    fclose($fh);
    return ['by_id' => $byId, 'by_name' => $byName, 'count' => count($byId)];
}

function lookup_genre(array $channel, array $genres): string
{
    $id = strtolower((string) ($channel['channel_id'] ?? ''));
    if ($id !== '' && isset($genres['by_id'][$id])) return $genres['by_id'][$id];
    $name = strtolower(preg_replace('/\s*\([^)]*\)\s*/', '', (string) ($channel['name'] ?? '')) ?? '');
    $name = trim(preg_replace('/\s*\[.*?\]\s*/', '', $name) ?? '');
    if ($name !== '' && isset($genres['by_name'][$name])) return $genres['by_name'][$name];
    return !empty($channel['group']) ? (string) $channel['group'] : '';
}
?>



