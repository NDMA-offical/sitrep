<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>District Villages Map - Mapbox</title>
<!-- Bootstrap JS (with Popper included) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Mapbox CSS -->
  <link rel="stylesheet" href="{{ asset('mazer') }}/static/css/mapbox-gl.css" />
  <style>
    body {
      margin: 0;
      padding: 0;
    }

    #inunMap {
      height: 80vh;
      width: 100%;
      background: #000;
    }

    .district-label {
      text-align: center;
      pointer-events: none;
      white-space: nowrap;
    }

    .district-label .count {
      font-size: 15px;
      font-weight: bold;
      color: #000;
      letter-spacing: 1px;
    }

    .district-label .district-name {
      display: block;
      font-size: 15px;
      font-weight: bold;
      color: #000;
      margin-top: 2px;
      text-transform: capitalize;
    }

    .mapboxgl-popup {
      max-width: 220px;
      font: 13px/1.5 'Arial', sans-serif;
    }
    /*.mapboxgl-popup-content {*/
    /*    background: #cdcdcd !important;*/
    /*}*/
    .legend {
      background: #fff;
      padding: 3px 3px;
      font-size: 12px;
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
      margin-bottom: 0px;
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

            #inunMap {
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

  <div id="inunMap"></div>
  <div id="inunlegend" class="legend"></div>

  <!-- Mapbox JS -->
  <script src="{{ asset('mazer') }}/static/js/map/mapbox-gl.js?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script>

  <!-- Your Data -->
  <script src="{{ asset('mazer/static/js/map/inun/simplified.js')}}?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script>
  <script src="{{ asset('mazer/static/js/map/inun/cummulative_deaths.js')}}?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script> <!-- ✅ Only villages data now -->
  <script src="{{ asset('storage/uploads/json-files/' . $latestInun->json_file)}}?v={{ \Carbon\Carbon::now()->format('Ymd') }}"></script>
<script>
    mapboxgl.accessToken = "{{ env('MAPBOX') }}";

    let inunMap = null;

    // 🔑 Color scale based on UC count
    function getColor(ucCount) {
        return ucCount > 100 ? '#FF0000' :   // Dark Red
            ucCount > 70 ? '#FFA500' :       // Orange
            ucCount > 30 ? '#155DFC' :       // Blue
            ucCount > 10 ? '#5cbfeb' :       // Cyan
            ucCount > 0 ? '#a7f1f5':                       // Gray
            '#e5e8e8';                       // Gray
    }

    function initInunMap() {
        if (inunMap) return; // already initialized

        // Normalize helper
        const normalizeName = (name) => name.toLowerCase().trim().replace(/_/g, ' ');

        // Attach UC + Tehsil counts to each district
        district.features.forEach(f => {
            const districtName = f.properties.name;

            const districtInunFeatures = inun.features.filter(feat =>
                feat.properties.District &&
                normalizeName(feat.properties.District) === normalizeName(districtName)
            );

            const ucSet = new Set();
            const tehsilSet = new Set();

            districtInunFeatures.forEach(feat => {
                if (feat.properties.UC_NAME) ucSet.add(feat.properties.UC_NAME);
                if (feat.properties.Tehsil) tehsilSet.add(feat.properties.Tehsil);
            });

            f.properties.ucCount = ucSet.size;
            f.properties.tehsilCount = tehsilSet.size;
        });

        inunMap = new mapboxgl.Map({
            container: 'inunMap',
            style: 'mapbox://styles/mapbox/light-v10',
            center: [69.3451, 30.3753],
            zoom: 4.5
        });

        inunMap.on('load', () => {
            // Hide default labels
            const layers = inunMap.getStyle().layers;
            layers.forEach(layer => {
                if (layer.type === 'symbol') inunMap.removeLayer(layer.id);
            });

            // District boundaries
            inunMap.addSource('districts', { type: 'geojson', data: district });
            inunMap.addLayer({
                id: 'district-fills',
                type: 'fill',
                source: 'districts',
                paint: {
                    'fill-color': [
                        'case',
                        ['>', ['get', 'ucCount'], 100], '#FF0000',
                        ['>', ['get', 'ucCount'], 70], '#FFA500',
                        ['>', ['get', 'ucCount'], 30], '#155DFC',
                        ['>', ['get', 'ucCount'], 10], '#5cbfeb',
                        ['>', ['get', 'ucCount'], 0], '#a7f1f5',
                        '#e5e8e8'
                    ],
                    'fill-opacity': 0.75
                }
            });
            inunMap.addLayer({
                id: 'district-borders',
                type: 'line',
                source: 'districts',
                paint: { 'line-color': '#000', 'line-width': 0.8 }
            });

            // Inundation polygons
            // inunMap.addSource('inun', { type: 'geojson', data: inun });
            // inunMap.addLayer({
            //     id: 'inun-fills',
            //     type: 'fill',
            //     source: 'inun',
            //     paint: {
            //         'fill-color': [
            //             'case',
            //             ['>', ['get', 'Area'], 10], '#FF0000',
            //             ['>', ['get', 'Area'], 5], '#FF6666',
            //             '#FF9999'
            //         ],
            //         'fill-opacity': 0.5
            //     }
            // });
            // inunMap.addLayer({
            //     id: 'inun-borders',
            //     type: 'line',
            //     source: 'inun',
            //     paint: { 'line-color': '#990000', 'line-width': 1.2 }
            // });

            // District click → UC + Tehsil counts popup
            // inunMap.on('click', 'district-fills', (e) => {
            //     const p = e.features[0].properties;

            //     document.querySelectorAll('.mapboxgl-popup').forEach(el => el.remove());
            //     new mapboxgl.Popup()
            //         .setLngLat(e.lngLat)
            //         .setHTML(`
            //             <strong style="color: #8f0202;font-size: 20px;">${p.name}</strong><br>
            //             <span style="color: black;font-size: 15px;">No of Affected Tehsil:</span><strong style="color: black;font-size: 15px;"> ${p.tehsilCount || '0'}</strong><br>
            //             <span style="color: black;font-size: 15px;">No of Affected UC:</span><strong style="color: black;font-size: 15px;"> ${p.ucCount || ''}</strong><br>
            //         `)
            //         .addTo(inunMap);
            // });

            // Inundation click → details popup
            // inunMap.on('click', 'inun-fills', (e) => {
            //     const p = e.features[0].properties;

            //     document.querySelectorAll('.mapboxgl-popup').forEach(el => el.remove());
            //     new mapboxgl.Popup()
            //         .setLngLat(e.lngLat)
            //         .setHTML(`
            //             <strong style="color: #8f0202;font-size: 20px;">${normalizeName(p.District) || 'N/A'}</strong><br>
            //             <div class="text-start"><span style="color: black;font-size: 15px;">Affected Tehsil:</span><strong style="color: black;font-size: 15px;"> ${normalizeName(p.Tehsil) || 'N/A'}</strong><br>
            //             <span style="color: black;font-size: 15px;">Affected UC:</span><strong style="color: black;font-size: 15px;">${normalizeName(p.UC_NAME) || 'N/A'}</strong><br>
            //             <span style="color: black;font-size: 15px;">Area:</span><strong style="color: black;font-size: 15px;"> ${p.Area ? p.Area.toFixed(2) + ' sq km' : 'N/A'}</strong></div>
            //         `)
            //         .addTo(inunMap);

            //     e.originalEvent.stopPropagation();
            // });

            // Labels
            function updateLabels() {
                const zoom = inunMap.getZoom();
                document.querySelectorAll('.mapboxgl-marker').forEach(el => el.remove());

                district.features.forEach(f => {
                    if (f.properties.ucCount <= 0) return;

                    const centroid = turf.centroid(f);
                    const coords = centroid.geometry.coordinates;

                    const ucCount = f.properties.ucCount;
                    const tehsilCount = f.properties.tehsilCount;
                    const name = f.properties.name;

                    let labelHTML = '';
                    if (zoom >= 8) {
                        labelHTML = `<span class="district-name">${name}</span>
                        <span style="color: black;font-size: 15px;">Tehsil Affected:</span><strong style="color: black;font-size: 15px;"> ${tehsilCount || '0'}</strong><br>
                        <span style="color: black;font-size: 15px;">UC Affected:</span><strong style="color: black;font-size: 15px;"> ${ucCount || '0'}</strong><br>
                        `;
                    } else if (zoom >= 6) {
                        labelHTML = `<div class="count">${ucCount}</div>`;
                    } else {
                        return;
                    }

                    const label = document.createElement('div');
                    label.className = 'district-label';
                    label.innerHTML = labelHTML;

                    new mapboxgl.Marker({ element: label, anchor: 'center' })
                        .setLngLat(coords)
                        .addTo(inunMap);
                });
            }
            inunMap.on('zoomend', updateLabels);
            updateLabels();

            // Legend
            const legend = document.getElementById('inunlegend');
            const grades = [1, 11, 31, 71, 101];
            legend.innerHTML = '<h4>UCs Affected</h4>';

            for (let i = 0; i < grades.length; i++) {
                const from = grades[i];
                const to = grades[i + 1] ? grades[i + 1] - 1 : '+';
                legend.innerHTML += `<div><i style="background:${getColor(from)}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}</div>`;
            }

            // legend.innerHTML += `<div style="margin-top:10px;"><strong>Inundation Areas</strong></div>`;
            // legend.innerHTML += `<div><i style="background:#FF4C4C"></i> Inundated Zone</div>`;
        });
    }

    // ✅ Modal open → init map
    document.querySelectorAll('.open-inundate-image').forEach(img => {
        img.addEventListener('click', () => {
            const modalElement = document.getElementById('imageInunModal');
            const modal = new bootstrap.Modal(modalElement);
            modal.show();

            modalElement.addEventListener('shown.bs.modal', () => {
                initInunMap();
                if (inunMap) inunMap.resize();
            }, { once: true });
        });
    });

    // ✅ Modal close → destroy map
    document.getElementById('imageInunModal').addEventListener('hidden.bs.modal', () => {
        if (inunMap) {
            inunMap.remove();
            inunMap = null;
            document.querySelectorAll('.mapboxgl-popup, .mapboxgl-marker').forEach(el => el.remove());
        }
    });
</script>




  <!-- Turf.js for centroids -->
  <script src="https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js"></script>
</body>

</html>