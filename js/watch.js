// Watch Page JavaScript Functions

// Utility Functions
function getParam(name){ 
	const u=new URL(window.location.href); 
	return u.searchParams.get(name) || ''; 
}

async function loadJSON(path){ 
	const r=await fetch(path,{cache:'no-cache'}); 
	if(!r.ok) throw new Error('load failed'); 
	return r.json(); 
}

function cacheGet(k){ 
	try{ 
		const v=localStorage.getItem(k); 
		if(!v) return null;
		const cached = JSON.parse(v);
		// Check if cache is still valid (10 minutes)
		if(cached.timestamp && (Date.now() - cached.timestamp) > 10*60*1000){
			localStorage.removeItem(k);
			return null;
		}
		return cached.data || null;
	}catch(e){ 
		return null; 
	} 
}

function cacheSet(k,v){ 
	try{ 
		const cacheData = {
			data: v,
			timestamp: Date.now()
		};
		localStorage.setItem(k, JSON.stringify(cacheData)); 
	}catch(e){} 
}

function norm(t){ 
	return (t||'').toString().trim().toLowerCase(); 
}

function normBasic(t){ 
	return (t||'').toString().toLowerCase().replace(/[^a-z0-9]+/g,''); 
}

function toArrayFromObject(obj){ 
	var arr=[]; 
	for(var k in (obj||{})){ 
		if(Object.prototype.hasOwnProperty.call(obj,k)){ 
			var it=obj[k]||{}; 
			it.title=it.name||it.title||k; 
			arr.push(it);
		} 
	} 
	return arr; 
}

// Ultra-fast anime search using index.json files
async function findAnimeFromIndex(preferredTitle){
	try{
		// Load both index files in parallel for maximum speed
		var [completedIndex, airingIndex] = await Promise.all([
			loadJSON('anime_completed/index.json'),
			loadJSON('anime_airing/index.json')
		]);
		
		var wantedNorm = norm(preferredTitle);
		var wantedBasic = normBasic(preferredTitle);
		
		// Enhanced search function with better validation
		async function searchInIndex(indexData, dirPath, indexName){
			if(!indexData || !indexData['الفهرس']) return null;
			
			var files = indexData['الفهرس'];
			var exactMatches = [];
			var partialMatches = [];
			
			// First pass: collect all potential matches
			for(var title in files){
				if(!files.hasOwnProperty(title)) continue;
				
				var t = norm(title);
				var b = normBasic(title);
				
				// Check for exact match
				if(t === wantedNorm){
					exactMatches.push({title: title, fileName: files[title], matchType: 'exact'});
				}
				// Check for partial match with stricter criteria
				else if(b && (b.indexOf(wantedBasic)>=0 || wantedBasic.indexOf(b)>=0)){
					// Only add if similarity is high enough
					var similarity = calculateTitleSimilarity(t, wantedNorm);
					if(similarity > 0.7) {
						partialMatches.push({title: title, fileName: files[title], matchType: 'partial', similarity: similarity});
					}
				}
			}
			
			// Sort partial matches by similarity
			partialMatches.sort(function(a, b) { return b.similarity - a.similarity; });
			
			// Process exact matches first
			for(var i=0; i<exactMatches.length; i++){
				var match = exactMatches[i];
				try{
					var part = await loadJSON(dirPath + '/' + match.fileName);
					if(part){
						var arr = toArrayFromObject(part);
						for(var j=0; j<arr.length; j++){
							var it = arr[j] || {};
							var itTitle = it.title || it.name || '';
							var itNorm = norm(itTitle);
							var itBasic = normBasic(itTitle);
							
							// Enhanced matching logic with validation
							if(itNorm === wantedNorm || 
							   (itBasic && (itBasic.indexOf(wantedBasic)>=0 || wantedBasic.indexOf(itBasic)>=0)) ||
							   itTitle.toLowerCase().includes(preferredTitle.toLowerCase()) ||
							   preferredTitle.toLowerCase().includes(itTitle.toLowerCase())){
								
								// Allow movies and regular anime
								
								// Validate that this is the correct anime
								if(validateAnimeMatch(it, preferredTitle)) {
									return it;
								}
							}
						}
					}
				}catch(e){
					console.warn('Error loading file:', match.fileName, e);
				}
			}
			
			// Process partial matches if no exact match found
			for(var i=0; i<partialMatches.length; i++){
				var match = partialMatches[i];
				try{
					var part = await loadJSON(dirPath + '/' + match.fileName);
					if(part){
						var arr = toArrayFromObject(part);
						for(var j=0; j<arr.length; j++){
							var it = arr[j] || {};
							var itTitle = it.title || it.name || '';
							var itNorm = norm(itTitle);
							var itBasic = normBasic(itTitle);
							
							// Enhanced matching logic with validation
							if(itNorm === wantedNorm || 
							   (itBasic && (itBasic.indexOf(wantedBasic)>=0 || wantedBasic.indexOf(itBasic)>=0)) ||
							   itTitle.toLowerCase().includes(preferredTitle.toLowerCase()) ||
							   preferredTitle.toLowerCase().includes(itTitle.toLowerCase())){
								
								// Allow movies and regular anime
								
								// Validate that this is the correct anime
								if(validateAnimeMatch(it, preferredTitle)) {
									return it;
								}
							}
						}
					}
				}catch(e){
					console.warn('Error loading file:', match.fileName, e);
				}
			}
			
			return null;
		}
		
		// Search in both indexes and compare results
		var completedResult = await searchInIndex(completedIndex, 'anime_completed', 'completed');
		var airingResult = await searchInIndex(airingIndex, 'anime_airing', 'airing');
		
		// Return the best match
		if(completedResult && airingResult) {
			// Both found, choose the one with better match
			var completedScore = calculateMatchScore(completedResult, preferredTitle);
			var airingScore = calculateMatchScore(airingResult, preferredTitle);
			return completedScore >= airingScore ? completedResult : airingResult;
		}
		
		return completedResult || airingResult;
	}catch(e){
		console.warn('Failed to search from index files:', e);
		return null;
	}
}

// Helper function to calculate title similarity
function calculateTitleSimilarity(title1, title2) {
	if(title1 === title2) return 1.0;
	if(title1.includes(title2) || title2.includes(title1)) return 0.9;
	
	// Simple word-based similarity
	var words1 = title1.split(/\s+/);
	var words2 = title2.split(/\s+/);
	var matches = 0;
	
	for(var i = 0; i < words1.length; i++) {
		for(var j = 0; j < words2.length; j++) {
			if(words1[i] === words2[j] || words1[i].includes(words2[j]) || words2[j].includes(words1[i])) {
				matches++;
				break;
			}
		}
	}
	
	return matches / Math.max(words1.length, words2.length);
}

// Helper function to calculate match score
function calculateMatchScore(anime, preferredTitle) {
	var animeTitle = anime.title || anime.name || '';
	var animeNorm = norm(animeTitle);
	var wantedNorm = norm(preferredTitle);
	
	if(animeNorm === wantedNorm) return 1.0;
	if(animeNorm.includes(wantedNorm) || wantedNorm.includes(animeNorm)) return 0.9;
	return calculateTitleSimilarity(animeNorm, wantedNorm);
}

// Validate that the anime matches the preferred title
function validateAnimeMatch(anime, preferredTitle) {
	if(!anime || typeof anime !== 'object') return false;
	
	var animeTitle = anime.title || anime.name || '';
	if(!animeTitle || animeTitle.trim() === '') return false;
	
	var animeNorm = norm(animeTitle);
	var wantedNorm = norm(preferredTitle);
	
	// Check title similarity
	var titleMatches = animeNorm === wantedNorm || 
		   animeNorm.includes(wantedNorm) || 
		   wantedNorm.includes(animeNorm) ||
		   calculateTitleSimilarity(animeNorm, wantedNorm) > 0.8;
	
	// Check content type match (movie vs regular anime)
	var contentTypeMatches = matchesContentType(preferredTitle, anime);
	
	return titleMatches && contentTypeMatches;
}

// دالة للتحقق من صحة بيانات الأنمي - نفس الطريقة المستخدمة في anime-page.js
function validateAnimeData(data, originalTitle) {
	if(!data || typeof data !== 'object') return false;
	
	// التحقق من وجود اسم الأنمي
	const animeName = data.name || data.title || data['اسم الأنمي'] || data['الاسم'] || '';
	if(!animeName || animeName.trim() === '') return false;
	
	// التحقق من وجود حلقات صالحة
	const episodes = data.episodes || data['الحلقات'] || data['حلقات'] || [];
	if(!Array.isArray(episodes) && !(episodes && typeof episodes === 'object')) return false;
	
	// التحقق من أن العنوان يطابق أو مشابه للعنوان الأصلي
	const normalizedAnimeName = normalizeTitle(animeName);
	const normalizedOriginal = normalizeTitle(originalTitle);
	
	// Check title similarity
	var titleMatches = normalizedAnimeName === normalizedOriginal || 
		   normalizedAnimeName.includes(normalizedOriginal) || 
		   normalizedOriginal.includes(normalizedAnimeName) ||
		   calculateTitleSimilarity(normalizedAnimeName, normalizedOriginal) > 0.6;
	
	// Check content type match (movie vs regular anime)
	var contentTypeMatches = matchesContentType(originalTitle, data);
	
	return titleMatches && contentTypeMatches;
}

// دالة تطبيع العناوين للمقارنة - نفس الطريقة المستخدمة في anime-page.js
function normalizeTitle(title){
	if(!title) return '';
	return title.toString()
		.toLowerCase()
		.trim()
		.replace(/[^\u0600-\u06FFa-zA-Z0-9\s]/g, '') // إزالة الرموز
		.replace(/\s+/g, ' ') // توحيد المسافات
		.trim();
}

// دالة للتحقق من نوع المحتوى (فيلم أم أنمي عادي)
function isMovieContent(title, animeData) {
	if(!title || !animeData) return false;
	
	const titleLower = title.toLowerCase();
	const animeTitle = (animeData.title || animeData.name || '').toLowerCase();
	
	// التحقق من وجود كلمات تشير إلى فيلم في العنوان المطلوب
	const movieKeywords = ['movie', 'فيلم', 'film', 'cinema', 'سينما', 'special', 'خاص'];
	const hasMovieKeyword = movieKeywords.some(keyword => titleLower.includes(keyword));
	
	// التحقق من وجود كلمات تشير إلى فيلم في عنوان الأنمي
	const animeHasMovieKeyword = movieKeywords.some(keyword => animeTitle.includes(keyword));
	
	// إذا كان العنوان المطلوب يحتوي على كلمة فيلم، أو كان عنوان الأنمي يحتوي على كلمة فيلم
	return hasMovieKeyword || animeHasMovieKeyword;
}

// دالة للتحقق من أن المحتوى يطابق النوع المطلوب
function matchesContentType(requestedTitle, animeData) {
	if(!requestedTitle || !animeData) return true;
	
	const isRequestedMovie = isMovieContent(requestedTitle, {title: requestedTitle});
	const isAnimeMovie = isMovieContent(requestedTitle, animeData);
	
	// إذا كان المطلوب فيلم، يجب أن يكون الأنمي فيلم أيضاً
	// إذا كان المطلوب أنمي عادي، يجب أن يكون الأنمي عادي أيضاً
	return isRequestedMovie === isAnimeMovie;
}

// Anime Search Functions
async function findAnimeInDir(dir, preferredTitle){
	var summary = null; 
	try{ 
		summary = await loadJSON(dir+'/summary.json'); 
	}catch(e){}
	
	var files = (summary && Array.isArray(summary['\u0627\u0644\u0645\u0644\u0641\u0627\u062a'])) ? summary['\u0627\u0644\u0645\u0644\u0641\u0627\u062a'] : [];
	if(!files.length){
		for(var i=1;i<=100;i++){
			files.push('airing_part'+i+'.json');
			files.push('completed_part'+i+'.json');
			files.push('part'+i+'.json');
		}
	}
	
	var wantedNorm = norm(preferredTitle);
	var wantedBasic = normBasic(preferredTitle);
	
	for(var f=0; f<files.length; f++){
		var part = await loadJSON(dir+'/'+files[f]); 
		if(!part) continue;
		var arr = toArrayFromObject(part);
		for(var j=0;j<arr.length;j++){
			var it = arr[j]||{}; 
			var t = it.title||it.name||'';
			var key = norm(t);
			if(key===wantedNorm){ return it; }
			var b = normBasic(t);
			if(b && (b.indexOf(wantedBasic)>=0 || wantedBasic.indexOf(b)>=0)) return it;
		}
	}
	return null;
}

async function loadAnimeFromSources(title){
	var cacheKey='watch_src:'+title; 
	var cached=cacheGet(cacheKey); 
	
	// Validate cached data before using it - use the new validation function
	if(cached && validateAnimeData(cached, title)) {
		return cached;
	}
	
	// Clear invalid cache
	if(cached && !validateAnimeData(cached, title)) {
		try {
			localStorage.removeItem(cacheKey);
			console.log('Cleared invalid watch cache for:', title);
		} catch(e) {
			console.warn('Failed to clear invalid cache:', e);
		}
	}
	
	// Try ultra-fast search from index files first
	var it = await findAnimeFromIndex(title);
	if(it && validateAnimeData(it, title)) {
		cacheSet(cacheKey, it);
		return it;
	}
	
	// Fallback to traditional search
	it = await findAnimeInDir('anime_airing', title);
	if(it && !validateAnimeData(it, title)) {
		it = null; // Clear invalid result
	}
	
	if(!it){ 
		try{ 
			it = await findAnimeInDir('anime_completed', title);
			if(it && !validateAnimeData(it, title)) {
				it = null; // Clear invalid result
			}
		}catch(e){} 
	}
	
	if(it && validateAnimeData(it, title)) {
		cacheSet(cacheKey, it);
		return it;
	}
	
	return null;
}

// Episode Processing Functions - Updated to match anime-page.js approach
function extractEpisodesWithServers(anime){
	var list=[]; 
	if(!anime||typeof anime!=='object') return list;
	
	// Additional validation to ensure we have the right anime
	if(!anime.title && !anime.name) {
		console.warn('Invalid anime data: missing title/name');
		return list;
	}
	
	function arabicIndicToLatin(s){
		var d={'\u0660':'0','\u0661':'1','\u0662':'2','\u0663':'3','\u0664':'4','\u0665':'5','\u0666':'6','\u0667':'7','\u0668':'8','\u0669':'9','\u06F0':'0','\u06F1':'1','\u06F2':'2','\u06F3':'3','\u06F4':'4','\u06F5':'5','\u06F6':'6','\u06F7':'7','\u06F8':'8','\u06F9':'9'};
		return String(s||'').replace(/[\u0660-\u0669\u06F0-\u06F9]/g,function(ch){return d[ch]||ch;});
	}
	
	function extractNum(value){
		if(typeof value==='number') return value;
		var txt = arabicIndicToLatin(value);
		var m = String(txt).match(/([0-9]+(?:\.[0-9]+)?)/);
		return m? parseFloat(m[1]) : NaN;
	}
	
	// Use the same approach as anime-page.js for episode extraction
	try{
		// معالجة الحلقات مع فحص أنواع مختلفة - نفس الطريقة المستخدمة في anime-page.js
		var episodes = [];
		if(Array.isArray(anime.episodes)){
			episodes = anime.episodes;
		} else if(Array.isArray(anime['الحلقات'])){
			episodes = anime['الحلقات'];
		} else if(Array.isArray(anime['حلقات'])){
			episodes = anime['حلقات'];
		} else if(anime.episodes && typeof anime.episodes === 'object'){
			// تحويل object إلى array
			episodes = Object.keys(anime.episodes).map(key => anime.episodes[key]);
		}
		
		// فلترة الحلقات الصالحة
		episodes = episodes.filter(ep => ep && (ep.episode_number || ep.number || ep.no));
		
		// معالجة كل حلقة
		for(var k=0; k<episodes.length; k++){
			var ep = episodes[k] || {};
			
			// Enhanced episode number extraction
			var num = ep.episode_number || 
					 ep.number || 
					 ep.no || 
					 ep.n || 
					 ep.ep || 
					 ep.episode || 
					 ep['\u0627\u0644\u062d\u0644\u0642\u0629'] ||  // Arabic: الحلقة
					 ep['\u0631\u0642\u0645'] ||                    // Arabic: رقم
					 ep['\u062d\u0644\u0642\u0629'] ||              // Arabic: حلقة
					 ep.ep_num || 
					 ep.episode_num || 
					 String(k + 1); // Fallback to index + 1
			
			// Allow all episodes including movies and special episodes
			
			// Enhanced server extraction with validation
			var servers = [];
			if(Array.isArray(ep.watch_servers)){
				servers = ep.watch_servers.filter(function(srv){
					return srv && srv.url && srv.name;
				});
			} else if(Array.isArray(ep.servers)){
				servers = ep.servers.filter(function(srv){
					return srv && srv.url && srv.name;
				});
			} else if(Array.isArray(ep.links)){
				servers = ep.links.filter(function(srv){
					return srv && srv.url && srv.name;
				});
			} else if(Array.isArray(ep.urls)){
				servers = ep.urls.filter(function(srv){
					return srv && srv.url && srv.name;
				});
			}
			
			// If no servers array but single URL exists
			if(!servers.length && (ep.episode_url || ep.url || ep.link || ep.watch_url)){
				var serverName = ep.server_name || ep.server || 'Server 1';
				var serverUrl = ep.episode_url || ep.url || ep.link || ep.watch_url;
				if(serverUrl && serverUrl.trim() !== ''){
					servers = [{name: serverName, url: serverUrl}];
				}
			}
			
			// Add episode with enhanced data
			list.push({ 
				episode_number: String(num), 
				episode_sort: extractNum(num), 
				watch_servers: servers,
				episode_title: ep.episode_title || ep.title || '',
				episode_description: ep.episode_description || ep.description || '',
				episode_duration: ep.episode_duration || ep.duration || '',
				episode_quality: ep.episode_quality || ep.quality || '',
				episode_url: ep.episode_url || ep.url || ep.link || ''
			});
		}
		
		// Fallback: if no episodes found, try to create from latest episode info
		if(!list.length && (anime.latest_episode || anime['\u0622\u062e\u0631 \u062d\u0644\u0642\u0629'] || anime['latest'] || anime['last'] || anime['\u0627\u062e\u0631 \u062d\u0644\u0642\u0629'])){
			var n = anime.latest_episode || anime['\u0622\u062e\u0631 \u062d\u0644\u0642\u0629'] || anime['latest'] || anime['last'] || anime['\u0627\u062e\u0631 \u062d\u0644\u0642\u0629'];
			list.push({ 
				episode_number: String(n), 
				episode_sort: extractNum(n), 
				watch_servers: [],
				episode_title: '',
				episode_description: '',
				episode_duration: '',
				episode_quality: '',
				episode_url: ''
			});
		}
		
		// Enhanced de-duplication with better key generation
		var seen = {};
		list = list.filter(function(e){ 
			var key = String(e.episode_number || '').toLowerCase().trim(); 
			if(seen[key]) return false; 
			seen[key] = true; 
			return true; 
		});
		
		// Sort episodes by episode_sort for proper ordering
		list.sort(function(a, b){
			var aNum = a.episode_sort;
			var bNum = b.episode_sort;
			if(isNaN(aNum) && isNaN(bNum)) return 0;
			if(isNaN(aNum)) return 1;
			if(isNaN(bNum)) return -1;
			return aNum - bNum;
		});
		
	}catch(e){
		console.warn('Failed to process episodes:', e);
		list = [];
	}
	
	return list;
}

// Server Selection
function pickServer(servers){ 
	if(!Array.isArray(servers) || !servers.length) return '';
	
	// Enhanced server preference order with more options
	const order = [
		'voe.sx', 'megamax', 'vk', 'videa', 'vidmoly', 'mega', 
		'mp4upload', 'uqload', 'vadbam', 'streamtape', 'doodstream',
		'streamlare', 'upstream', 'mixdrop', 'streamhub', 'streamwish'
	];
	
	// First try exact matches
	for(const pref of order){ 
		const s = servers.find(function(x){ 
			var name = (x.name || '').toLowerCase();
			return name.includes(pref) || name.includes(pref.replace('.', ''));
		}); 
		if(s && s.url && s.url.trim() !== '') return s.url; 
	}
	
	// Then try partial matches
	for(const pref of order){ 
		const s = servers.find(function(x){ 
			var name = (x.name || '').toLowerCase();
			return name.indexOf(pref) >= 0;
		}); 
		if(s && s.url && s.url.trim() !== '') return s.url; 
	}
	
	// Finally, return first valid server
	for(var i = 0; i < servers.length; i++){
		if(servers[i] && servers[i].url && servers[i].url.trim() !== ''){
			return servers[i].url;
		}
	}
	
	return '';
}

// Video Player Functions
function setPlayer(src){
	var wrapper = document.querySelector('.videoWrapper');
	if(!wrapper) return;
	
	var f = wrapper.querySelector('iframe');
	if(!f){ 
		f=document.createElement('iframe'); 
		f.setAttribute('frameborder','0'); 
		f.setAttribute('allowfullscreen',''); 
		wrapper.insertBefore(f, wrapper.firstChild); 
	}
	
	var ph = wrapper.querySelector('.no-src-placeholder'); 
	if(ph) ph.remove();
	
	if(src){ 
		f.style.display='block'; 
		f.src = src; 
	} else {
		f.style.display='none';
		var empty=document.createElement('div'); 
		empty.className='no-src-placeholder'; 
		empty.style.textAlign='center'; 
		empty.style.padding='20px';
		empty.innerHTML='<img src="images/no-contents.png" alt="لا يوجد مصدر تشغيل" style="max-width: 320px; width: 100%; height: auto; filter: brightness(0) invert(1);" />';
		wrapper.appendChild(empty);
	}
}

// DOM Helper Functions
function el(sel){ 
	return document.querySelector(sel); 
}

function create(tag, cls){ 
	var e=document.createElement(tag); 
	if(cls) e.className=cls; 
	return e; 
}

// UI Rendering Functions
function renderServers(servers){
	var cont = document.querySelector('.episode-servers');
	if(!cont){
		cont = create('div','episode-servers'); 
		cont.style.marginTop='12px';
		var host = el('.episode-watch-conteiner .container');
		var before = host ? host.querySelector('.watch-episodes-list') : null;
		if(host){ 
			if(before){ 
				host.insertBefore(cont, before); 
			} else { 
				host.appendChild(cont); 
			} 
		}
	}
	
	cont.innerHTML = '';
	var title = create('h3'); 
	title.textContent = 'سيرفرات المشاهدة'; 
	title.style.color = '#fff'; 
	title.style.textAlign='center'; 
	title.style.margin='14px 0 8px'; 
	cont.appendChild(title);
	
	var wrap = create('div'); 
	wrap.style.textAlign='center'; 
	cont.appendChild(wrap);
	
	(servers||[]).forEach(function(srv, idx){ 
		var btn = create('a'); 
		btn.href='#'; 
		btn.textContent = (srv.name||('Server '+(idx+1))); 
		btn.className = 'btn btn-primary'; 
		btn.style.margin='4px'; 
		btn.onclick=function(e){ 
			e.preventDefault(); 
			setPlayer(srv.url); 
		}; 
		wrap.appendChild(btn); 
	});
}

function renderEpisodesList(title, episodes, currentEp){
	var cont = document.querySelector('.watch-episodes-list');
	if(!cont){ 
		cont = create('div','watch-episodes-list'); 
		cont.style.marginTop='18px'; 
		el('.episode-watch-conteiner .container').appendChild(cont); 
	}
	
	cont.innerHTML = '';
	var h = create('h3'); 
	h.textContent='الحلقات'; 
	h.style.color='#fff'; 
	h.style.textAlign='center'; 
	h.style.margin='14px 0 10px'; 
	cont.appendChild(h);
	
	var nav = create('div'); 
	nav.className = 'episodes-nav'; 
	cont.appendChild(nav);
	
	(episodes||[]).forEach(function(ep){ 
		var a = create('a'); 
		a.href='watch.php?title='+encodeURIComponent(title)+'&ep='+encodeURIComponent(ep.episode_number||''); 
		a.className='ep-pill'; 
		a.textContent = ep.episode_number||''; 
		if((ep.episode_number||'')===currentEp){ 
			a.classList.add('active'); 
		} 
		nav.appendChild(a); 
	});
}

function setPrevNext(title, episodes, currentIndex){
	var prevA = document.querySelector('.previous-episode a');
	var nextA = document.querySelector('.next-episode a');
	
	if(prevA){ 
		if(currentIndex>0){ 
			var pep=episodes[currentIndex-1]; 
			prevA.href='watch.php?title='+encodeURIComponent(title)+'&ep='+encodeURIComponent(pep.episode_number||''); 
			prevA.parentElement.classList.remove('disabled'); 
		} else { 
			prevA.href='#'; 
			prevA.parentElement.classList.add('disabled'); 
		} 
	}
	
	if(nextA){ 
		if(currentIndex<episodes.length-1){ 
			var nep=episodes[currentIndex+1]; 
			nextA.href='watch.php?title='+encodeURIComponent(title)+'&ep='+encodeURIComponent(nep.episode_number||''); 
			nextA.parentElement.classList.remove('disabled'); 
		} else { 
			nextA.href='#'; 
			nextA.parentElement.classList.add('disabled'); 
		} 
	}
}

// Main Initialization
window.addEventListener('DOMContentLoaded', async function(){
	var title=getParam('title'); 
	var ep=getParam('ep');
	
	if(title){ 
		var h=document.querySelector('.episode-watch-head h2'); 
		if(h){ 
			h.textContent=title+(ep?(' - '+ep):''); 
		} 
	}
	
    try{
        const anime = await loadAnimeFromSources(title);
        if(anime){
            // Additional validation before processing episodes - use the new validation function
            if(!validateAnimeData(anime, title)) {
                console.warn('Invalid anime data detected, clearing cache and retrying...');
                try {
                    localStorage.removeItem('watch_src:' + title);
                } catch(e) {
                    console.warn('Failed to clear cache:', e);
                }
                return;
            }
            
            var episodes = extractEpisodesWithServers(anime);
            
            // Log episode count for debugging
            console.log(`Loaded ${episodes.length} episodes for: ${title}`);

            // sort using robust numeric extraction (supports Arabic-Indic digits)
            try{
                episodes.sort(function(a,b){
                    var va = (typeof a.episode_sort==='number' && !isNaN(a.episode_sort)) ? a.episode_sort : parseFloat(a.episode_number);
                    var vb = (typeof b.episode_sort==='number' && !isNaN(b.episode_sort)) ? b.episode_sort : parseFloat(b.episode_number);
                    if(isNaN(va) && isNaN(vb)) return String(a.episode_number).localeCompare(String(b.episode_number), 'ar');
                    if(isNaN(va)) return 1;
                    if(isNaN(vb)) return -1;
                    return va - vb;
                });
            }catch(e){}

            // Normalize episode parameter and match robustly (handles Arabic-Indic digits and variants like 01)
            function arabicIndicToLatinLocal(s){
                var d={'\u0660':'0','\u0661':'1','\u0662':'2','\u0663':'3','\u0664':'4','\u0665':'5','\u0666':'6','\u0667':'7','\u0668':'8','\u0669':'9','\u06F0':'0','\u06F1':'1','\u06F2':'2','\u06F3':'3','\u06F4':'4','\u06F5':'5','\u06F6':'6','\u06F7':'7','\u06F8':'8','\u06F9':'9'};
                return String(s||'').replace(/[\u0660-\u0669\u06F0-\u06F9]/g,function(ch){return d[ch]||ch;});
            }
            function extractNumLocal(value){
                if(typeof value==='number') return value;
                var txt = arabicIndicToLatinLocal(value);
                var m = String(txt).match(/([0-9]+(?:\.[0-9]+)?)/);
                return m? parseFloat(m[1]) : NaN;
            }
            var targetNum = extractNumLocal(ep);
            var idx = -1;
            if(!isNaN(targetNum)){
                idx = episodes.findIndex(function(e){
                    var en = (typeof e.episode_sort==='number' && !isNaN(e.episode_sort)) ? e.episode_sort : extractNumLocal(e.episode_number);
                    return !isNaN(en) && en === targetNum;
                });
            }
            if(idx < 0){
                // fallback to strict string compare
                idx = episodes.findIndex(function(e){ return String(e.episode_number||'')===String(ep||''); });
            }
            idx = Math.max(0, idx);
            var found = episodes[idx] || episodes[episodes.length-1] || null;
			
			// set poster image using helper if available
			var posterEl = document.getElementById('posterImg');
			if(posterEl){
				var posterPath = null;
				try{
					if(typeof findBestImageWithValidation === 'function') posterPath = await findBestImageWithValidation(title);
					else if(typeof findBestImage === 'function') posterPath = findBestImage(title);
				}catch(err){}
				if(posterPath && /^img\//.test(posterPath)){
					posterPath = posterPath.replace(/^img\//, 'assets/imgs/');
				}
				posterEl.src = posterPath || 'images/thumbnail-default-category.png';
			}
			
			// render servers
			renderServers(found ? (found.watch_servers||[]) : []);
			
			// lazy init: only when user clicks poster
			var starter = document.getElementById('posterPlay');
			if(starter){ 
				starter.addEventListener('click', function(){ 
					starter.style.display='none'; 
					var url = (found && Array.isArray(found.watch_servers) && found.watch_servers[0]) ? (found.watch_servers[0].url || '') : (found ? pickServer(found.watch_servers) : ''); 
					setPlayer(url); 
				}); 
			}
			
			renderEpisodesList(title, episodes, found ? (found.episode_number||'') : '');
			setPrevNext(title, episodes, idx);
		}
	}catch(e){ 
		console.warn(e); 
	}

    // Watch Page UI Controls JavaScript

// Search and Menu Controls
(function($){
	$('#showSearch').on('click', function(e){ 
		e.preventDefault(); 
		$('#searchContent').stop(true,true).slideDown(200); 
	});
	
	$('#hideSearch').on('click', function(e){ 
		e.preventDefault(); 
		$('#searchContent').stop(true,true).slideUp(200); 
	});
	
	$('#touch-menu').on('click', function(e){ 
		e.preventDefault(); 
		$('.menu').stop(true,true).slideToggle(200); 
	});
})(jQuery);

});
