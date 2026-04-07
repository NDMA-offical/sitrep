<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>District Death Map - Mapbox</title>

    <!-- Mapbox CSS -->
    <link rel="stylesheet" href="{{ asset('mazer') }}/static/css/mapbox-gl.css" />
    <!-- <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet" /> -->
    <style>
        body {
            margin: 0;
            padding: 0;
        }

        #map {
            height: 80vh;
            width: 100%;
            background: #000;
        }

        .district-label {
            text-align: center;
            pointer-events: none;
        }

        .district-label .count {
            font-size: 18px;
            font-weight: bold;
            color: #000;
            letter-spacing: 1px;
        }

        .district-label .district-name {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #000;
            margin-top: 2px;
            text-transform: capitalize;
        }

        .mapboxgl-popup {
            max-width: 220px;
            font: 13px/1.5 'Arial', sans-serif;
        }

        .legend {
            background: #fff;
            padding: 12px 14px;
            font-size: 13px;
            color: #333;
            border-radius: 8px;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.2);
            line-height: 1.6;
            position: absolute;
            bottom: 20px;
            right: 20px;
        }

        .legend h4 {
            font-size: 15px;
            margin: 0 0 10px;
            color: #7e003a;
        }

        .legend div {
            margin-bottom: 5px;
        }

        .legend i {
            display: inline-block;
            width: 20px;
            height: 12px;
            margin-right: 10px;
            border-radius: 3px;
        }

        @media (max-width: 768px) {
            .mapboxgl-canvas {
                height: 250px !important;
            }

            #map {
                height: 250px !important;
                width: 100%;
                background: #000;
            }
            .legend {
                font-size: 10px;
                line-height: 1;
                padding: 4px 5px;
            }
            .legend h4 {
                font-size: 10px;
            }
            .mapboxgl-ctrl-attrib{
                display: none !important
            }
        }
    </style>
</head>

<body>

    <div id="map"></div>
    <div id="legend" class="legend"></div>

    <!-- Mapbox JS -->
    <!-- <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script> -->
    <script src="{{ asset('mazer') }}/static/js/map/mapbox-gl.js?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script>
    <!-- <script src="{{ asset('mazer') }}/static/js/map/district_polygon.js"></script> -->
     <script src="{{ asset('mazer/static/js/map/district_polygon.js') }}?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script>

    <script>
        mapboxgl.accessToken = "{{ env('MAPBOX') }}";

        let map; // Mapbox instance
        let deaths = {}; // Deaths data from API

        // Safer lookup for death info
        function getDeathInfo(districtName) {
            const cleanName = districtName.toLowerCase().trim();
            for (const province in deaths) {
                const match = deaths[province].find(entry =>
                    entry.district.toLowerCase().trim() === cleanName
                );
                if (match) return match;
            }
            return null;
        }

        function getColor(deathCount, type) {
            const count = Number(deathCount); // ensure numeric

            if (type === 'operation') {
                console.log(type, "type color", count);
                return count > 400000 ? '#FF0000' :
                    count > 300000 ? '#FFA500' :
                    count > 200000 ? '#155DFC' :
                    count > 100000 ? '#5fc7f5' :
                    count > 0 ? '#b5e4f9' :
                    '#e5e8e8';
            }else if ( type === 'crop') {
                console.log(type, "type color", count);
                return count > 100000 ? '#FF0000' :
                    count > 50000 ? '#FFA500' :
                    count > 10000 ? '#155DFC' :
                    count > 1000 ? '#5fc7f5' :
                    count > 0 ? '#b5e4f9' :
                    '#e5e8e8';
            } else {
                console.log("else part", count);
                return count > 50 ? '#FF0000' :
                    count > 30 ? '#FFA500' :
                    count > 15 ? '#155DFC' :
                    count > 0 ? '#74D4FF' :
                    '#e5e8e8';
            }
        }


        function initOrUpdateMap(apiData) {
            deaths = apiData.data;
            const type = apiData.type;
            // Attach type-specific info to districts
            district.features.forEach(f => {
                const info = getDeathInfo(f.properties.name) || {};
                // Keep numeric values directly in properties
                f.properties.total = info.total || 0;
                f.properties.male = info.male || 0;
                f.properties.female = info.female || 0;
                f.properties.children = info.children || 0;
                f.properties.full = info.full || 0;
                f.properties.partial = info.partial || 0;
                f.properties.no_of_village = info.no_of_village || 0;
                f.properties.no_of_people_affected = info.no_of_people_affected || 0;
                f.properties.no_of_operation = info.no_of_operation || 0;
                f.properties.no_of_people_rescue = info.no_of_people_rescue || 0;
                f.properties.no_of_relief_camp = info.no_of_relief_camp || 0;
                f.properties.no_of_medical_camp = info.no_of_medical_camp || 0;
                f.properties.bridges = info.bridges || 0;
                f.properties.roads = info.roads || 0;
                f.properties.area = info.area || 0;

                // Convert activities object into array of strings
                f.properties.activities = info.activities ? JSON.stringify(info.activities) : null;

            });

            if (!map) {
                map = new mapboxgl.Map({
                    container: 'map',
                    style: 'mapbox://styles/mapbox/light-v10',
                    center: [69.3451, 30.3753],
                    zoom: 4.5
                });

                map.addControl(new mapboxgl.NavigationControl(), 'top-right');

                map.on('load', () => {
                    // Remove symbol labels
                    map.getStyle().layers.forEach(layer => {
                        if (layer.type === 'symbol') map.removeLayer(layer.id);
                    });

                    map.addSource('districts', {
                        type: 'geojson',
                        data: district
                    });

                    if(type === 'operation'){
                        map.addLayer({
                            id: 'district-fills',
                            type: 'fill',
                            source: 'districts',
                            paint: {
                                'fill-color': [
                                    'case',
                                    ['>', ['get', 'total'], 400000], '#FF0000',
                                    ['>', ['get', 'total'], 300000], '#FFA500',
                                    ['>', ['get', 'total'], 200000], '#155DFC',
                                    ['>', ['get', 'total'], 100000], '#74D4FF',
                                    ['>', ['get', 'total'], 0], '#b5e4f9',
                                    '#e5e8e8'
                                ],
                                'fill-opacity': 0.8
                            }
                        });
                    }else if(type == 'crop'){
                        map.addLayer({
                            id: 'district-fills',
                            type: 'fill',
                            source: 'districts',
                            paint: {
                                'fill-color': [
                                    'case',
                                    ['>', ['get', 'total'], 100000], '#FF0000',
                                    ['>', ['get', 'total'], 50000], '#FFA500',
                                    ['>', ['get', 'total'], 10000], '#155DFC',
                                    ['>', ['get', 'total'], 1000], '#74D4FF',
                                    ['>', ['get', 'total'], 0], '#b5e4f9',
                                    '#e5e8e8'
                                ],
                                'fill-opacity': 0.8
                            }
                        });
                    }else{
                        map.addLayer({
                            id: 'district-fills',
                            type: 'fill',
                            source: 'districts',
                            paint: {
                                'fill-color': [
                                    'case',
                                    ['>', ['get', 'total'], 50], '#FF0000',
                                    ['>', ['get', 'total'], 30], '#FFA500',
                                    ['>', ['get', 'total'], 15], '#155DFC',
                                    ['>', ['get', 'total'], 0], '#74D4FF',
                                    '#e5e8e8'
                                ],
                                'fill-opacity': 0.8
                            }
                        });
                    }

                    map.addLayer({
                        id: 'district-borders',
                        type: 'line',
                        source: 'districts',
                        paint: {
                            'line-color': '#000',
                            'line-width': 0.8
                        }
                    });

                    // Popup click (type-aware)
                    map.on('click', 'district-fills', (e) => {
                        const p = e.features[0].properties;
                        const total = p.total;

                        if (total <= 0) return;

                        let html = '';
                        switch (type) {
                            case 'death':
                            case 'injuri':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Male:</b> ${p.male}<br>
                            <b>Female:</b> ${p.female}<br>
                            <b>Children:</b> ${p.children}<br>
                        `;
                                break;
                            case 'house':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Full:</b> ${p.full}<br>
                            <b>Partial:</b> ${p.partial}<br>
                        `;
                                break;
                                case 'village':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>No of Village:</b> ${p.no_of_village}<br>
                            <b>No of People Affected:</b> ${p.no_of_people_affected}<br>
                        `;
                                break;
                            case 'operation':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>No of Operation:</b> ${p.no_of_operation}<br>
                            <b>No of People Rescued/Evacuated:</b> ${p.no_of_people_rescue}<br>
                        `;
                                break;
                            case 'relief':
                                let activitiesHtml = '';
                                if (p.activities) {
                                    const activitiesObj = JSON.parse(p.activities); // convert back to object
                                    for (const [name, count] of Object.entries(activitiesObj)) {
                                        activitiesHtml += `<b>${name}:</b> ${count}<br>`;
                                    }
                                }

                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Total Item:</b> ${total}<br>
                            ${activitiesHtml}
                        `;
                            case 'Frelief':
                                let FactivitiesHtml = '';
                                if (p.activities) {
                                    const activitiesObj = JSON.parse(p.activities); // convert back to object
                                    for (const [name, count] of Object.entries(activitiesObj)) {
                                        FactivitiesHtml += `<b>${name}:</b> ${count}<br>`;
                                    }
                                }

                                html = `
                                        <strong>${p.name}</strong><br>
                                        <b>Total Item:</b> ${total}<br>
                                        ${FactivitiesHtml}
                                    `;
                                break;
                            case 'rcamp':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Relief Camp:</b> ${p.no_of_relief_camp}<br>
                        `;
                                break;
                            case 'mcamp':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Medical Camp:</b> ${p.no_of_medical_camp}<br>
                        `;
                                break;
                            case 'road':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Roads:</b> ${p.roads} (Kms)<br>
                            <b>Bridges:</b> ${p.bridges}<br>
                        `;
                                break;
                            case 'crop':
                                html = `
                            <strong>${p.name}</strong><br>
                            <b>Land Affected (In Acre):</b> ${p.area}<br>
                        `;
                        }

                        new mapboxgl.Popup()
                            .setLngLat(e.lngLat)
                            .setHTML(html)
                            .addTo(map);
                    });

                    // Labels update on zoom (show type total)
                    function updateLabels() {
                        const zoom = map.getZoom();
                        document.querySelectorAll('.mapboxgl-marker').forEach(el => el.remove());
                        if (zoom < 6) return;

                        district.features.forEach(f => {
                            const total = f.properties.total;
                            if (total <= 0) return;

                            const coords = turf.centerOfMass(f).geometry.coordinates;
                            const label = document.createElement('div');
                            label.className = 'district-label';
                            // label.innerHTML = zoom >= 7 ?
                            //     `<div class="count">${total}</div><span class="district-name">${f.properties.name}</span>` :
                            //     `<div class="count">${total}</div>`;
                            if (type === "Frelief") {
                                // Show only district name
                                label.innerHTML =`<div class="count">${f.properties.name}</div>`;
                            }else if(type === "road" || type === "crop") {
                                label.innerHTML =`<div class="count">${f.properties.name}</div>`;
                            }
                             else {
                                // Normal logic
                                label.innerHTML = zoom >= 7
                                    ? `<div class="count">${total}</div><span class="district-name">${f.properties.name}</span>`
                                    : `<div class="count">${total}</div>`;
                            }



                            new mapboxgl.Marker({
                                    element: label,
                                    anchor: 'center'
                                })
                                .setLngLat(coords)
                                .addTo(map);
                        });
                    }

                    map.on('zoomend', updateLabels);
                    updateLabels();

                    // Legend (unchanged)
                    const legend = document.getElementById('legend');

                    if (type === 'operation') {
                        const grades = [1, 100000, 200000, 300000, 400000];
                        legend.innerHTML = '';
                        for (let i = 0; i < grades.length; i++) {
                            const from = grades[i];
                            const to = grades[i + 1] ? grades[i + 1] - 1 : '+';

                            // pick a value inside the range for color
                            const testValue = (to === '+') ? from + 100000 : (from + (grades[i + 1] - from) / 2);

                            legend.innerHTML +=
                                `<div><i style="background:${getColor(testValue, type)}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}</div>`;
                        }
                    }else if(type === 'crop') {
                        const grades = [1, 1000, 10000, 50000, 100000];
                        legend.innerHTML = '';
                        for (let i = 0; i < grades.length; i++) {
                            const from = grades[i];
                            const to = grades[i + 1] ? grades[i + 1] - 1 : '+';

                            // pick a value inside the range for color
                            const testValue = (to === '+') ? from + 100000 : (from + (grades[i + 1] - from) / 2);

                            legend.innerHTML +=
                                `<div><i style="background:${getColor(testValue, type)}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}</div>`;
                        }
                    } else {
                        const grades = [1, 16, 31, 51];
                        legend.innerHTML = '';
                        for (let i = 0; i < grades.length; i++) {
                            const from = grades[i];
                            const to = grades[i + 1] ? grades[i + 1] - 1 : '+';

                            const testValue = (to === '+') ? from + 10 : (from + (grades[i + 1] - from) / 2);

                            legend.innerHTML +=
                                `<div><i style="background:${getColor(testValue, type)}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}</div>`;
                        }
                    }

                });

            } else {
                if (map.getSource('districts')) {
                    map.getSource('districts').setData(district);
                }
            }
        }


        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-GB', {
                day: 'numeric',
                month: 'long',
                year: 'numeric'
            });
        }

        // Modal click handler
        document.querySelectorAll('.open-modal-image').forEach(function(img) {
            img.addEventListener('click', function() {
                const type = this.getAttribute('data-type');
                const mapType = this.getAttribute('map-type');
                const dateFrom = this.getAttribute('date-from');
                const provinceId = this.getAttribute('data-province');
                const dateTo = this.getAttribute('date-to');
                const modalElement = document.getElementById('imageModal');
                const modal = new bootstrap.Modal(modalElement);
                const modalTitle = modalElement.querySelector('.modal-title');
                const modalDate = modalElement.querySelector('.model-date');

                let title = '';
                switch (mapType) {
                    case 'death':
                        title = 'Deceased Map';
                        break;
                    case 'Cdeath':
                        title = 'Cumulative Deceased Map';
                        break;
                    case 'Injuri':
                        title = 'Injured Map';
                        break;
                    case 'CInjuri':
                        title = 'Cumulative Injured Map';
                        break;
                    case 'house':
                        title = 'Damages Zonation Map';
                        break;
                    case 'Chouse':
                        title = 'Cumulative Damages Zonation Map';
                        break;
                    case 'village':
                        title = 'Villages Inundated Map';
                        break;
                    case 'Cvillage':
                        title = 'Cumulative Villages Inundated Map';
                        break;
                    case 'operation':
                        title = 'Rescued/Evacuated Operations Map';
                        break;
                    case 'Coperation':
                        title = 'Cumulative Rescued/Evacuated Operations Map';
                        break;
                    case 'relief':
                        title = 'Relief Items Map';
                        break;
                    case 'fRelief':
                        title = 'Federal Relief Items Map';
                        break;
                    case 'Crelief':
                        title = 'Cumulative Relief Items Map';
                        break;
                    case 'fRCelief':
                        title = 'Cumulative Federal Relief Items Map';
                        break;
                    case 'rcamp':
                        title = 'Relief Camps Map';
                        break;
                    case 'Crcamp':
                        title = 'Cumulative Relief Camps Map';
                        break;
                    case 'mcamp':
                        title = 'Medical Camps Map';
                        break;
                    case 'Cmcamp':
                        title = 'Cumulative Medical Camps Map';
                        break;
                    case 'road':
                        title = 'Infrastructure Damages Zonation Map';
                        break;
                    case 'Croad':
                        title = 'Cumulative Infrastructure Damages Zonation Map';
                        break;
                    case 'crop':
                        title = 'Inundation Area Damage Map ';
                        break;
                    case 'Ccrop':
                        title = 'Cumulative Inundation Area Damage Map';
                        break;
                    default:
                        title = 'Map';
                }

                modalTitle.textContent = title;
                modalDate.textContent = `(${formatDate(dateFrom)} to ${formatDate(dateTo)})`;

                const url = `/sitrep/report-json?date_from=${dateFrom}&date_to=${dateTo}&type=${type}&province_id=${provinceId}`;
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        initOrUpdateMap(data);
                        modal.show();
                    });
                document.getElementById('imageModal').addEventListener('shown.bs.modal', function() {
                    if (map) {
                        map.resize();
                    }
                });
                // Destroy map instance when modal is closed
                document.getElementById('imageModal').addEventListener('hidden.bs.modal', function() {
                    if (map) {
                        map.remove(); // clean up Mapbox instance
                        map = null;
                    }
                });

            });
        });
    </script>

    <!-- Turf.js for label positioning -->
    <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
</body>

</html>