(function($){
	$('#showSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideDown(200); });
	$('#hideSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideUp(200); });
	$('#touch-menu').on('click', function(e){ e.preventDefault(); $('.menu').stop(true,true).slideToggle(200); });
})(jQuery);

// Search functionality for anime
(function(){
	function getParam(name){ 
		const u = new URL(window.location.href); 
		return u.searchParams.get(name) || ''; 
	}

	function cacheGetAll(){ 
		try{ 
			var v = localStorage.getItem('search_all_cache_v2'); 
			return v ? JSON.parse(v) : null; 
		} catch(e){ 
			return null; 
		} 
	}

	function cacheSetAll(list){ 
		try{ 
			localStorage.setItem('search_all_cache_v2', JSON.stringify({at: Date.now(), data: list})); 
		} catch(e){} 
	}

	function cacheGetPart(i){ 
		try{ 
			var v = localStorage.getItem('search_part_'+i); 
			return v ? JSON.parse(v) : null; 
		} catch(e){ 
			return null; 
		} 
	}

	function cacheSetPart(i, o){ 
		try{ 
			localStorage.setItem('search_part_'+i, JSON.stringify(o)); 
		} catch(e){} 
	}

	async function loadPart(path){ 
		var r = await fetch(path, {cache: 'no-cache'}); 
		if(!r.ok) throw new Error('failed '+path); 
		return r.json(); 
	}
	
	async function loadJSON(path){ 
		var r = await fetch(path, {cache: 'no-cache'}); 
		if(!r.ok) throw new Error('failed '+path); 
		return r.json(); 
	}

	async function getMaxIndexFromSummary(summaryPath, partPrefix){
		try{
			var r = await fetch(summaryPath, {cache: 'no-cache'});
			if(!r.ok) throw new Error('failed '+summaryPath);
			var j = await r.json();
			var files = Array.isArray(j['الملفات']) ? j['الملفات'] : [];
			var re = new RegExp('^'+partPrefix+'(\\d+)\\.json$');
			var maxIdx = 0;
			for(var i = 0; i < files.length; i++){
				var name = files[i] || '';
				var m = name.match(re);
				if(m){ 
					var n = parseInt(m[1], 10); 
					if(!isNaN(n) && n > maxIdx) maxIdx = n; 
				}
			}
			if(maxIdx > 0) return maxIdx;
			var cnt = parseInt(j['عدد_الملفات'] || 0, 10);
			return isNaN(cnt) ? 0 : cnt;
		} catch(e){ 
			return 0; 
		}
	}

	async function loadRange(prefix, startIndex, maxProbe, batch, keyPrefix){
		var parts = []; 
		var missesStreak = 0;
		for(var start = startIndex; start <= maxProbe; start += batch){
			var tasks = [];
			for(var i = start; i < start + batch && i <= maxProbe; i++){
				var cp = cacheGetPart(keyPrefix + '_' + i);
				if(cp) {
					tasks.push(Promise.resolve({ok: true, idx: i, data: cp}));
				} else {
					tasks.push(loadPart(prefix + i + '.json').then(function(d){ 
						return {ok: true, idx: i, data: d}; 
					}).catch(function(){ 
						return {ok: false, idx: i, data: null}; 
					}));
				}
			}
			var res = await Promise.all(tasks);
			for(var j = 0; j < res.length; j++){
				var r = res[j];
				if(r.ok && r.data){ 
					parts.push(r.data); 
					cacheSetPart(keyPrefix + '_' + r.idx, r.data); 
					missesStreak = 0; 
				} else { 
					missesStreak++; 
				}
			}
			if(missesStreak >= batch * 1.5) break;
		}
		return parts;
	}

	function toArrayFromObject(obj){ 
		var arr = []; 
		for(var k in obj){ 
			if(Object.prototype.hasOwnProperty.call(obj, k)){ 
				var it = obj[k] || {}; 
				it.title = it.name || k; 
				arr.push(it);
			} 
		} 
		return arr; 
	}

	function getAnimeType(item){ 
		var t = item['النوع']; 
		if(!t || String(t).trim() === '') return 'TV'; 
		var c = String(t).trim(); 
		var valid = ['TV', 'ONA', 'OVA', 'Movie', 'Special', 'Music', 'Web']; 
		return valid.indexOf(c) >= 0 ? c : c; 
	}

	function findBestImageSafe(title){
		try{
			if(typeof findBestImage === 'function'){
				var img = findBestImage(title);
				if(img){
					if(img.indexOf('img/') === 0){ 
						img = 'assets/imgs/' + img.slice(4); 
					}
					return img;
				}
			}
		} catch(e){}
		return 'images/thumbnail-default-category.png';
	}

	function buildCard(item){
		var title = item.title || 'Unknown'; 
		var type = getAnimeType(item); 
		var status = item['حالة الأنمي'] || ''; 
		var img = findBestImageSafe(title); 
		var href = 'anime.php?title=' + encodeURIComponent(title);
		return '\
\t\t\t\t<div class="col-lg-2 col-md-3 col-sm-3 col-xs-4 col-no-padding col-mobile-no-padding" style="padding:6px;">\
\t\t\t\t\t<div class="anime-card-container" data-href="'+href+'" style="cursor:pointer;">\
\t\t\t\t\t\t<div class="anime-card-poster">\
\t\t\t\t\t\t\t<div class="hover ehover6">\
\t\t\t\t\t\t\t\t<img class="img-responsive" src="'+img+'" alt="'+title+'" loading="lazy" decoding="async" onerror="this.src=\'images/thumbnail-default-category.png\'"/>\
\t\t\t\t\t\t\t\t<a href="'+href+'" class="overlay"></a>\
\t\t\t\t\t\t\t</div>\
\t\t\t\t\t\t\t'+(status ? '<div class="anime-card-status"><a href="#">'+status+'</a></div>' : '')+'\
\t\t\t\t\t\t</div>\
\t\t\t\t\t\t<div class="anime-card-details">\
\t\t\t\t\t\t\t<div class="anime-card-type"><a href="#">'+type+'</a></div>\
\t\t\t\t\t\t\t<div class="anime-card-title" title="'+title+'"><h3><a href="'+href+'">'+title+'</a></h3></div>\
\t\t\t\t\t\t</div>\
\t\t\t\t\t</div>\
\t\t\t\t</div>';
	}

	// Ultra-fast loading using index.json files
	async function loadFromIndexFiles(){
		try{
			// Load both index files in parallel for maximum speed
			var [completedIndex, airingIndex] = await Promise.all([
				loadJSON('anime_completed/index.json'),
				loadJSON('anime_airing/index.json')
			]);
			
			var allAnime = [];
			
			// Process completed anime from index
			if(completedIndex && completedIndex['الفهرس']){
				var completedAnime = Object.keys(completedIndex['الفهرس']).map(function(title){
					return { title: title, 'حالة الأنمي': 'مكتمل', type: 'completed' };
				});
				allAnime = allAnime.concat(completedAnime);
			}
			
			// Process airing anime from index
			if(airingIndex && airingIndex['الفهرس']){
				var airingAnime = Object.keys(airingIndex['الفهرس']).map(function(title){
					return { title: title, 'حالة الأنمي': 'يعرض الان', type: 'airing' };
				});
				allAnime = allAnime.concat(airingAnime);
			}
			
			return allAnime;
		}catch(e){
			console.warn('Failed to load from index files:', e);
			return null;
		}
	}

	async function loadAllAnimeData(progressCb){
		// Try ultra-fast loading from index files first
		try{
			var indexData = await loadFromIndexFiles();
			if(indexData && indexData.length > 0){
				if(progressCb) progressCb(indexData, true);
				// Cache the index data for next time
				cacheSetAll(indexData);
				return indexData;
			}
		}catch(e){}
		
		// Fallback to regular cache
		var cached = cacheGetAll();
		if(cached && Array.isArray(cached.data) && cached.data.length){ 
			if(progressCb) progressCb(cached.data, true); 
			return cached.data; 
		}

		var allParts = [];

		// Load completed anime
		var completedMax = await getMaxIndexFromSummary('anime_completed/summary.json', 'completed_part');
		if(!completedMax || completedMax < 1) completedMax = 80;
		var completedParts = await loadRange('anime_completed/completed_part', 1, completedMax, 10, 'completed');
		allParts = allParts.concat(completedParts);

		if(progressCb){ 
			var cur = []; 
			allParts.forEach(function(p){ 
				cur = cur.concat(toArrayFromObject(p)); 
			}); 
			progressCb(cur, false); 
		}

		// Load airing anime
		var airingMax = await getMaxIndexFromSummary('anime_airing/summary.json', 'airing_part');
		if(!airingMax || airingMax < 1) airingMax = 17;
		var airingParts = await loadRange('anime_airing/airing_part', 1, airingMax, 10, 'airing');
		allParts = allParts.concat(airingParts);

		var all = [];
		allParts.forEach(function(p){ 
			all = all.concat(toArrayFromObject(p)); 
		});

		if(progressCb){ 
			progressCb(all, false); 
		}

		cacheSetAll(all);
		return all;
	}

	function searchAnime(allAnime, query){
		if(!query || !query.trim()) return allAnime;

		var searchTerm = query.toLowerCase().trim();
		return allAnime.filter(function(anime){
			var title = (anime.title || '').toLowerCase();
			var story = (anime.story || '').toLowerCase();
			var genres = (anime['التصنيفات'] || anime['Genres'] || '').toString().toLowerCase();

			return title.indexOf(searchTerm) !== -1 || 
				   story.indexOf(searchTerm) !== -1 || 
				   genres.indexOf(searchTerm) !== -1;
		});
	}

	function renderResults(results, query, page){
		var grid = document.getElementById('resultsGrid');
		var title = document.getElementById('searchTitle');

		if(title){
			if(query){
				title.textContent = 'نتائج البحث عن: "' + query + '" (' + results.length + ')';
			} else {
				title.textContent = 'جميع الأنميات (' + results.length + ')';
			}
		}

		if(!grid) return;

		if(!results || results.length === 0){
			grid.innerHTML = '';
			renderPagination(0, PER_PAGE, 1);
			toggleNoResults();
			return;
		}

		var currentPage = page || 1;
		var start = (currentPage - 1) * PER_PAGE;
		var end = start + PER_PAGE;
		var pageResults = results.slice(start, end);

		grid.innerHTML = pageResults.map(buildCard).join('');
		renderPagination(results.length, PER_PAGE, currentPage);
	}

	function renderPagination(total, perPage, current){
		var pager = document.getElementById('listPager'); 
		if(!pager) return;

		var totalPages = Math.max(1, Math.ceil(total / perPage));
		var html = '<ul class="pagination">';

		function li(label, page, disabled, active){
			html += '<li' + (disabled ? ' class="disabled"' : '') + (active ? ' class="active"' : '') + '><a href="#" data-page="' + page + '">' + label + '</a></li>';
		}

		li('السابق', Math.max(1, current - 1), current === 1, false);

		var windowSize = 2;
		var pages = [];
		pages.push(1);

		for(var p = current - windowSize; p <= current + windowSize; p++){
			if(p > 1 && p < totalPages) pages.push(p);
		}

		if(totalPages > 1) pages.push(totalPages);

		pages = pages.filter(function(v, i, a){ return a.indexOf(v) === i; }).sort(function(a, b){ return a - b; });

		for(var i = 0; i < pages.length; i++){
			var pg = pages[i];
			if(i > 0 && pg !== pages[i - 1] + 1){ 
				html += '<li class="disabled"><a href="#">…</a></li>'; 
			}
			li(String(pg), pg, false, pg === current);
		}

		li('التالي', Math.min(totalPages, current + 1), current === totalPages, false);

		html += '</ul>';
		pager.innerHTML = html;

		pager.onclick = function(e){ 
			var a = e.target.closest('a'); 
			if(!a) return; 
			e.preventDefault(); 
			var n = parseInt(a.getAttribute('data-page') || '1', 10); 
			if(!isNaN(n)){ 
				CURRENT_PAGE = n; 
				var results = searchAnime(ALL_ANIME, getParam('s'));
				renderResults(results, getParam('s'), CURRENT_PAGE); 
			} 
		};
	}

	function toggleNoResults(){
		var grid = document.getElementById('resultsGrid');
		var empty = !grid || grid.children.length === 0;
		var holder = document.getElementById('noResults');
		if(holder){ 
			holder.style.display = (!IS_LOADING && empty) ? 'block' : 'none'; 
		}
	}

	var ALL_ANIME = [];
	var IS_LOADING = false;
	var PER_PAGE = 24; // 24 anime per page
	var CURRENT_PAGE = 1;

	window.addEventListener('DOMContentLoaded', async function(){
		var searchQuery = getParam('s');

		var searchInput = document.querySelector('input[name="s"]');
		if(searchInput && searchQuery){
			searchInput.value = searchQuery;
		}

		IS_LOADING = true;

		// Try instant loading from cache first
		try{
			var cached = cacheGetAll();
			if(cached && Array.isArray(cached.data) && cached.data.length){
				ALL_ANIME = cached.data.slice();
				var results = searchAnime(ALL_ANIME, searchQuery);
				renderResults(results, searchQuery, CURRENT_PAGE);
				IS_LOADING = false;
				// Load fresh data in background
				loadAllAnimeData(function(cur, fromCache){
					if(!fromCache){
						ALL_ANIME = cur.slice();
						var results = searchAnime(ALL_ANIME, searchQuery);
						renderResults(results, searchQuery, CURRENT_PAGE);
					}
				});
				return;
			}
		}catch(e){}

		try{
			await loadAllAnimeData(function(cur, fromCache){
				ALL_ANIME = cur.slice();
				var results = searchAnime(ALL_ANIME, searchQuery);
				renderResults(results, searchQuery, CURRENT_PAGE);
				IS_LOADING = false;
			});
		} catch(e){ 
			console.warn(e); 
			IS_LOADING = false; 
			renderResults([], searchQuery, CURRENT_PAGE); 
		}

		document.addEventListener('click', function(e){ 
			var card = e.target && e.target.closest && e.target.closest('.anime-card-container'); 
			if(card){ 
				if(e.target.closest('a')) return; 
				var href = card.getAttribute('data-href'); 
				if(href){ 
					window.location.href = href; 
				} 
			} 
		});

		var grid = document.getElementById('resultsGrid');
		if(grid){
			var mo = new MutationObserver(toggleNoResults);
			mo.observe(grid, { childList: true, subtree: false });
		}

		setTimeout(toggleNoResults, 0);
	});
})();


