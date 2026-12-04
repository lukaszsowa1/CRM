{* Custom: widget „Mapa kontrahentów” (Home_AccountsMap_Dashboard) – Leaflet + leaflet.markercluster
   (biblioteki z public_html/libraries, ładowane przy pierwszym użyciu). *}
{strip}
	<script type="text/javascript">
	{literal}
		YetiForce_Widget_Js('YetiForce_AccountsMap_Widget_Js', {
			/** Jednorazowe załadowanie Leaflet i markercluster (JS + CSS). */
			loadLibraries: function () {
				if (this.librariesPromise) {
					return this.librariesPromise;
				}
				const css = (href) => {
					if (!document.querySelector('link[href="' + href + '"]')) {
						$('<link rel="stylesheet" type="text/css">').attr('href', href).appendTo('head');
					}
				};
				const script = (src) =>
					new Promise((resolve, reject) => {
						const el = document.createElement('script');
						el.src = src;
						el.onload = resolve;
						el.onerror = reject;
						document.head.appendChild(el);
					});
				css('libraries/leaflet/dist/leaflet.css');
				css('libraries/leaflet.markercluster/dist/MarkerCluster.css');
				css('libraries/leaflet.markercluster/dist/MarkerCluster.Default.css');
				this.librariesPromise = (window.L ? Promise.resolve() : script('libraries/leaflet/dist/leaflet.js')).then(() =>
					window.L && L.markerClusterGroup ? null : script('libraries/leaflet.markercluster/dist/leaflet.markercluster.js')
				);
				return this.librariesPromise;
			}
		}, {
			loadScrollbar: function () {
				const widget = this.getContainer();
				const content = widget.find('.dashboardWidgetContent');
				if (!content.length) {
					return;
				}
				const height = widget.innerHeight() - widget.find('.dashboardWidgetHeader').outerHeight();
				content.css({ height: height + 'px', 'max-height': height + 'px', overflow: 'hidden' });
				if (this.map) {
					this.map.invalidateSize();
				}
			},
			postLoadWidget: function () {
				this._super();
				this.loadMap();
			},
			postRefreshWidget: function () {
				this._super();
				this.loadMap();
			},
			loadMap: function () {
				const element = this.getContainer().find('.js-map-container').get(0);
				if (!element) {
					return;
				}
				const d = this.getWidgetData(true);
				YetiForce_AccountsMap_Widget_Js.loadLibraries().then(() => {
					if (this.map) {
						this.map.remove();
						this.map = null;
					}
					this.loadScrollbar();
					const map = (this.map = L.map(element, { scrollWheelZoom: false, worldCopyJump: true }));
					/* referrerPolicy: YetiForce wysyła „Referrer-Policy: no-referrer”, a serwery kafelków OSM bez nagłówka
					   Referer zwracają 403 „Access blocked”. Dla samych kafelków wysyłamy tylko domenę (bez ścieżki i parametrów). */
					L.tileLayer(d.tileServer, { maxZoom: 18, referrerPolicy: 'strict-origin-when-cross-origin', attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" rel="noreferrer noopener" target="_blank">OpenStreetMap</a>' }).addTo(map);
					map.on('focus', () => map.scrollWheelZoom.enable());
					map.on('blur', () => map.scrollWheelZoom.disable());
					const esc = (text) => $('<div></div>').text(String(text)).html();
					const cluster = L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 45 });
					const bounds = [];
					d.points.forEach((p) => {
						const radius = 6 + (d.maxSales ? Math.sqrt(p.sales / d.maxSales) * 12 : 0);
						const marker = L.circleMarker([p.lat, p.lon], { radius: radius, color: '#ffffff', weight: 2, fillColor: p.color, fillOpacity: 0.9 });
						marker.bindTooltip(esc(p.name), { direction: 'top', offset: [0, -radius] });
						marker.bindPopup(
							'<div style="min-width:180px"><a href="' + esc(p.url) + '" style="font-weight:600">' + esc(p.name) + '</a>' +
								(p.city ? '<div style="color:#5b6474">' + esc(p.city) + '</div>' : '') +
								'<div style="margin-top:4px">Sprzedaż (12 mies.): <b>' + esc(p.salesText) + '</b></div>' +
								'<div>Zamówienia: <b>' + p.orders + '</b></div>' +
								'<div style="color:#5b6474">Opiekun: ' + esc(p.owner) + '</div></div>'
						);
						cluster.addLayer(marker);
						bounds.push([p.lat, p.lon]);
					});
					map.addLayer(cluster);
					if (bounds.length) {
						map.fitBounds(bounds, { padding: [24, 24], maxZoom: 12 });
					}
					if (!this.resizeObserver) {
						this.resizeObserver = new ResizeObserver(() => this.map && this.map.invalidateSize());
						this.resizeObserver.observe(this.getContainer().get(0));
					}
				});
			}
		});
	{/literal}
	</script>
	{include file=\App\Layout::getTemplatePath('dashboards/AnalyticsHeader.tpl', $MODULE_NAME)}
{/strip}
