<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>District Death Map</title>

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <style>
    #map {
      height: 80vh;
      width: 100%;
      background: #026902e0;
    }

    .leaflet-tooltip.district-label {
      background-color: rgba(255, 250, 250, 0.95); /* Softer white */
      border: 1px solid #b22222; /* Dark red border */
      border-radius: 6px;
      font-weight: 900;
      font-size: 14px;
      color: #8b0000; /* Richer red */
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
      text-align: center;
      text-shadow: 0.5px 0.5px 0 #fff;
      line-height: 1.2;
      max-width: 180px;
      padding: 4px 6px;
      white-space: normal;
      word-wrap: break-word;
    }
    .custom-popup {
      font-size: 14px;
      font-family: 'Segoe UI', Candara, sans-serif;
      padding: 12px;
      background: #ffffff;
      border-radius: 10px;
      line-height: 1.5;
      box-shadow: 0 0 10px rgba(0,0,0,0.15);
      border: 1px solid #ddd;
      color: #333;
    }
    .custom-popup strong {
      display: block;
      font-size: 16px;
      color: #c1003a;
      margin-bottom: 6px;
    }
    .custom-popup b {
      color: #800000;
    }
    /* Legend styling */
    .info.legend {
      background: #fff;
      padding: 12px 14px;
      font-size: 13px;
      color: #333;
      border-radius: 8px;
      box-shadow: 0 0 12px rgba(0,0,0,0.2);
      line-height: 1.6;
    }

    .info.legend h4 {
      font-size: 15px;
      margin: 0 0 10px;
      color: #7e003a;
    }

    .info.legend i {
      display: inline-block;
      width: 20px;
      height: 12px;
      margin-right: 10px;
      border-radius: 3px;
    }
    .leaflet-popup-content{
      margin: 0px !important;
    }
  </style>
</head>
<body>

  <div id="map"></div>

  <!-- Leaflet JS -->
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

  <!-- Your Data -->
  <script src="{{ asset('mazer') }}/static/js/map/district_polygon.js"></script>
  <!-- <script src="{{ asset('mazer') }}/static/js/map/cummulative_deaths.js"></script> -->

<script>
  let dynamicMap;
  let deathsData = {}; // Store API data globally
  const districtTooltips = [];
  function getDeathInfo(districtName) {
      for (const province in deathsData) {
          const match = deathsData[province].find(entry =>
              entry.district.toLowerCase().trim() === districtName.toLowerCase().trim()
          );
          if (match) return match;
      }
      return null;
  }

  function getColor(deathCount) {
      return deathCount > 50 ? '#641e16' :
            deathCount > 30 ? '#7e003a' :
            deathCount > 15 ? '#c1003a' :
            deathCount > 5  ? '#e03c31' :
            deathCount > 0  ? '#ffb3ab' :
                              '#e5e8e8';
  }

  function initOrUpdateMap(data) {
      // Save data globally
      deathsData = data.data;

      // Remove old map if exists
      if (dynamicMap) {
          dynamicMap.remove();
      }

      dynamicMap = L.map('map').setView([30.3753, 69.3451], 5);

      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          attribution: '&copy; OpenStreetMap contributors'
      }).addTo(dynamicMap);
      
      L.geoJSON(district, {
          style: function (feature) {
              const districtName = feature.properties.DISTRICT;
              const info = getDeathInfo(districtName);
              const count = info ? info.total : 0;

              return {
                  color: 'black',
                  weight: 1,
                  fillColor: getColor(count),
                  fillOpacity: 0.8
              };
          },
          onEachFeature: function (feature, layer) {
              const name = feature.properties.DISTRICT;
              const info = getDeathInfo(name);
              console.log(info)
              if(info){
                console.log(info.activities);
              }
              const total = info ? info.total : 0;
              let popupContent = ``;
                switch (data.type) {
                    case 'death':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Male:</b> ${info.male}<br>
                            <b>Female:</b> ${info.female}<br>
                            <b>Children:</b> ${info.children}<br>
                          </div>
                        `;
                      }
                      break;
                    case 'injuri':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Male:</b> ${info.male}<br>
                            <b>Female:</b> ${info.female}<br>
                            <b>Children:</b> ${info.children}<br>
                          </div>
                        `;
                      }
                      break;
                    case 'house':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total:</b> ${total}<br>
                            <b>Full:</b> ${info.full}<br>
                            <b>Partial:</b> ${info.partial}<br>
                          </div>
                        `;
                      }
                      break;
                    case 'operation':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>No of Operation:</b> ${info.no_of_operation}<br>
                            <b>No of People Rescued:</b> ${info.no_of_people_rescue}<br>
                          </div>
                        `;
                      }
                      break;
                    case 'relief':
                      if (total > 0) {
                        let activitiesHtml = '';

                        if (info.activities) {
                          for (const [activityName, count] of Object.entries(info.activities)) {
                            activitiesHtml += `<b>${activityName}:</b> ${count}<br>`;
                          }
                        }

                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total Item:</b> ${info.total}<br>
                            ${activitiesHtml}
                          </div>
                        `;

                      }
                      break;
                    case 'rcamp':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total:</b> ${info.total}<br>
                            <b>Relief Camp:</b> ${info.no_of_relief_camp}<br>
                          </div>
                        `;
                      }
                      break;
                    case 'mcamp':
                      if (total > 0) {
                        popupContent = `
                          <div class="custom-popup">
                            <strong>${name}</strong><br>
                            <b>Total:</b> ${info.total}<br>
                            <b>Medical Camp:</b> ${info.no_of_medical_camp}<br>
                          </div>
                        `;
                      }
                      break;
              }
              if (total > 0) {
                  layer.bindPopup(popupContent);

                  const tooltip = L.tooltip({
                      permanent: true,
                      direction: 'center',
                      className: 'district-label',
                      offset: [0, 0]
                  }).setContent(`${name}: ${total}`);
                  //zoom toggle
                  districtTooltips.push({ layer, tooltip, name, total });
                  layer.bindTooltip(tooltip);

              }

              layer.on('mouseover', function () {
                  this.setStyle({ weight: 2, color: '#000', fillOpacity: 0.9 });
                  this.bringToFront();
              });

              layer.on('mouseout', function () {
                  this.setStyle({ weight: 0.5, color: 'black', fillOpacity: 0.8 });
              });
          }
      }).addTo(dynamicMap);
        function toggleLabels() {
          const zoom = dynamicMap.getZoom();
          districtTooltips.forEach(({ layer, tooltip, name, total }) => {
            if (zoom >= 7) {
              tooltip.setContent(`${name}: ${total}`);
            } else {
              tooltip.setContent(`${total}`);
            }
            layer.openTooltip();
          });
        }

        dynamicMap.on('zoomend', toggleLabels);
        toggleLabels();
      // Legend control
      const legend = L.control({ position: 'bottomright' });

      legend.onAdd = function () {
        const div = L.DomUtil.create('div', 'info legend');
        const grades = [0, 1, 6, 16, 31, 51];
        const labels = [];

        div.innerHTML += '<h4>Count Details</h4>';

        for (let i = 0; i < grades.length; i++) {
          const from = grades[i];
          const to = grades[i + 1] ? grades[i + 1] - 1 : '+';
          const color = getColor(from);

          labels.push(
            `<i style="background:${color}"></i> ${from}${to !== '+' ? '&ndash;' + to : '+'}`
          );
        }

        div.innerHTML += labels.join('<br>');
        return div;
      };

      legend.addTo(dynamicMap);

      setTimeout(() => {
          dynamicMap.invalidateSize();
      }, 500);
    }


  function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-GB', {
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });
  }


  document.querySelectorAll('.open-modal-image').forEach(function(img) {
      img.addEventListener('click', function() {
          const type = this.getAttribute('data-type');
          const mapType = this.getAttribute('map-type');
          const dateFrom = this.getAttribute('date-from');
          const dateTo = this.getAttribute('date-to');
          const modalElement = document.getElementById('imageModal');
          const modal = new bootstrap.Modal(modalElement);
          // Find title and p elements
          const modalTitle = modalElement.querySelector('.modal-title');
          const modalDate = modalElement.querySelector('.model-date');

          // Prepare title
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
            case 'operation':
              title = 'Rescued Operation Map';
              break;
            case 'Coperation':
              title = 'Cumulative Rescued Operation Map';
              break;
            case 'relief':
              title = 'Relief Items Map';
              break;
            case 'Crelief':
              title = 'Cumulative Relief Item Map';
              break;
            case 'rcamp':
              title = 'Relief Camp Map';
              break;
            case 'Crcamp':
              title = 'Cumulative Relief Camp Map';
              break;
            case 'mcamp':
              title = 'Medical Camp Map';
              break;
            case 'Cmcamp':
              title = 'Cumulative Medical Camp Map';
              break;
            default:
              title = 'Map';
          }

          // Set modal header content
          modalTitle.textContent = title;
          modalDate.textContent = `(${formatDate(dateFrom)} to ${formatDate(dateTo)})`;
          const url = `/sitrep/report-json?date_from=${dateFrom}&date_to=${dateTo}&type=${type}`;

          fetch(url)
              .then(response => response.json())
              .then(data => {
                  initOrUpdateMap(data);
                  modal.show();
              });
      });
    });
</script>

</body>
</html>
