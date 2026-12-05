import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const STATUS_STYLES = {
    new: { color: '#C53030', fillColor: '#C53030' },
    acknowledged: { color: '#B7791F', fillColor: '#B7791F' },
    dispatched: { color: '#318FCB', fillColor: '#318FCB' },
    resolved: { color: '#2F9E68', fillColor: '#2F9E68' },
    false_alarm: { color: '#8A94A6', fillColor: '#8A94A6' },
};

function markerStyle(status) {
    const style = STATUS_STYLES[status] ?? STATUS_STYLES.new;

    return {
        radius: 9,
        weight: 2,
        opacity: 1,
        ...style,
        fillOpacity: 0.85,
    };
}

export function registerGunshotAlertComponents(Alpine) {
    Alpine.data('gunshotAlerts', (config) => ({
        alerts: [],
        markers: {},
        map: null,
        source: null,
        toast: null,
        toastTimer: null,
        muted: false,
        audioContext: null,
        strings: config.strings ?? {},

        init() {
            this.alerts = Array.isArray(config.alerts) ? config.alerts : [];
            this.muted = localStorage.getItem('gunshot-alerts-muted') === '1';

            document.addEventListener('pointerdown', () => this.ensureAudio(), { once: true });

            this.$watch('muted', (value) => {
                localStorage.setItem('gunshot-alerts-muted', value ? '1' : '0');
            });

            this.$nextTick(() => {
                this.initMap();
                this.connect();
            });
        },

        initMap() {
            if (! this.$refs.map) {
                return;
            }

            this.map = L.map(this.$refs.map, { scrollWheelZoom: false })
                .setView(config.center, config.zoom);

            L.tileLayer(config.tileUrl, {
                attribution: config.attribution,
                maxZoom: 19,
            }).addTo(this.map);

            this.alerts.forEach((alert) => this.upsert(alert));

            this.$nextTick(() => this.map.invalidateSize());
        },

        connect() {
            if (typeof EventSource === 'undefined') {
                return;
            }

            this.source = new EventSource(config.streamUrl);

            this.source.addEventListener('gunshot-alert', (event) => {
                try {
                    this.handle(JSON.parse(event.data));
                } catch {
                    // Ignore malformed events; the stream will continue.
                }
            });
        },

        handle(alert) {
            if (! alert || ! alert.id) {
                return;
            }

            const isNew = ! this.markers[alert.id];

            this.upsert(alert);

            if (isNew) {
                this.pushToast(alert);
                this.playSound();
            }
        },

        upsert(alert) {
            if (! this.map) {
                return;
            }

            const latitude = Number(alert.latitude);
            const longitude = Number(alert.longitude);

            if (! Number.isFinite(latitude) || ! Number.isFinite(longitude)) {
                return;
            }

            const position = [latitude, longitude];
            const existing = this.markers[alert.id];

            if (existing) {
                existing.setLatLng(position);
                existing.setStyle(markerStyle(alert.status));
                existing.setPopupContent(this.popupContent(alert));
            } else {
                const marker = L.circleMarker(position, markerStyle(alert.status))
                    .addTo(this.map)
                    .bindPopup(this.popupContent(alert));

                marker.on('popupopen', () => this.map.panTo(marker.getLatLng()));

                this.markers[alert.id] = marker;
            }

            this.alerts = [alert, ...this.alerts.filter((item) => item.id !== alert.id)];
        },

        popupContent(alert) {
            const container = document.createElement('div');

            const link = document.createElement('a');
            link.href = alert.url;
            link.className = 'font-semibold text-brand hover:underline';
            link.textContent = `#${alert.id} — ${alert.area || alert.sensor}`;
            container.append(link);

            const sensor = document.createElement('p');
            sensor.className = 'mt-1 text-xs text-muted';
            sensor.textContent = `${this.strings.sensor}: ${alert.sensor}`;
            container.append(sensor);

            const confidence = document.createElement('p');
            confidence.className = 'mt-0.5 text-xs text-muted';
            confidence.textContent = `${this.strings.confidence}: ${Number(alert.confidence).toFixed(3)}`;
            container.append(confidence);

            const detected = document.createElement('p');
            detected.className = 'mt-0.5 text-xs text-muted';
            detected.textContent = `${this.strings.detected}: ${alert.detected_at_local ?? '—'}`;
            container.append(detected);

            if (alert.low_confidence) {
                const low = document.createElement('p');
                low.className = 'mt-1 text-xs font-semibold text-warning';
                low.textContent = this.strings.lowConfidence;
                container.append(low);
            }

            if (alert.is_test) {
                const test = document.createElement('p');
                test.className = 'mt-1 text-xs font-semibold text-violet';
                test.textContent = this.strings.test;
                container.append(test);
            }

            return container;
        },

        pushToast(alert) {
            this.toast = {
                ...alert,
                testLabel: this.strings.test,
                viewLabel: this.strings.view,
            };

            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.toast = null;
            }, 10000);
        },

        toggleMute() {
            this.muted = ! this.muted;

            if (! this.muted) {
                this.ensureAudio();
            }
        },

        ensureAudio() {
            if (this.muted) {
                return;
            }

            const AudioContext = window.AudioContext || window.webkitAudioContext;

            if (! AudioContext) {
                return;
            }

            this.audioContext ??= new AudioContext();

            if (this.audioContext.state === 'suspended') {
                this.audioContext.resume().catch(() => {});
            }
        },

        playSound() {
            if (this.muted || ! this.audioContext || this.audioContext.state !== 'running') {
                return;
            }

            const context = this.audioContext;
            const startAt = context.currentTime;

            [0, 0.18].forEach((offset, index) => {
                const oscillator = context.createOscillator();
                const gain = context.createGain();
                const at = startAt + offset;

                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(index === 0 ? 880 : 660, at);

                gain.gain.setValueAtTime(0.0001, at);
                gain.gain.exponentialRampToValueAtTime(0.18, at + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.16);

                oscillator.connect(gain).connect(context.destination);
                oscillator.start(at);
                oscillator.stop(at + 0.18);
            });
        },

        destroy() {
            clearTimeout(this.toastTimer);
            this.source?.close();
            this.map?.remove();
        },
    }));
}
