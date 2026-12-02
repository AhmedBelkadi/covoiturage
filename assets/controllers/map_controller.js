import { Controller } from '@hotwired/stimulus';
import L from 'leaflet';
import 'leaflet/dist/leaflet.min.css';

/*
 * Draws a trip on an OpenStreetMap background: <div data-controller="map" ...>
 * Leaflet is only downloaded on the pages that show a map.
 */
/* stimulusFetch: 'lazy' */
export default class extends Controller {
    static values = { tileUrl: String, stops: Array, line: Array };

    connect() {
        // Turbo may restore a page that already contains an old map.
        this.element.replaceChildren();
        this.map = L.map(this.element, { scrollWheelZoom: false });

        // The attribution must stay visible (tile usage policy).
        L.tileLayer(this.tileUrlValue, {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(this.map);

        const road = L.polyline(this.lineValue, { color: '#17181b', weight: 4 }).addTo(this.map);

        this.stopsValue.forEach((stop) => {
            // textContent: a city name is never read as HTML.
            const label = document.createElement('span');
            label.textContent = stop.name;

            L.circleMarker([stop.lat, stop.lng], { radius: 7, color: '#17181b', fillColor: '#d4dc3a', fillOpacity: 1 })
                .bindTooltip(label)
                .addTo(this.map);
        });

        this.map.fitBounds(road.getBounds(), { padding: [20, 20] });
    }

    disconnect() {
        this.map.remove();
    }
}
