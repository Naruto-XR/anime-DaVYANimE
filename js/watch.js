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
		return v? JSON.parse(v): null; 
	}catch(e){ 
		return null; 
	} 
}

function cacheSet(k,v){ 
	try{ 
		localStorage.setItem(k, JSON.stringify(v)); 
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
	if(cached) return cached;
	
	var it = await findAnimeInDir('anime_airing', title);
	if(!it){ 
		try{ 
			it = await findAnimeInDir('anime_completed', title); 
		}catch(e){} 
	}
	if(it) cacheSet(cacheKey, it);
	return it;
}

// Episode Processing Functions
function extractEpisodesWithServers(anime){
	var list=[]; 
	if(!anime||typeof anime!=='object') return list;
	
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
	
	var keys=['\u0627\u0644\u062d\u0644\u0642\u0627\u062a','\u062d\u0644\u0642\u0627\u062a','episodes','eps','episodes_list'];
	for(var i=0;i<keys.length;i++){
		var raw=anime[keys[i]];
		var arr = Array.isArray(raw)? raw : (raw && typeof raw==='object'? toArrayFromObject(raw) : null);
		if(Array.isArray(arr)){
			for(var k=0;k<arr.length;k++){
				var ep=arr[k]||{};
				var num=ep.episode_number||ep.number||ep.no||ep.n||ep.ep||ep['\u0627\u0644\u062d\u0644\u0642\u0629']||ep['\u0631\u0642\u0645']||'';
				var servers = Array.isArray(ep.watch_servers)? ep.watch_servers: (Array.isArray(ep.servers)? ep.servers: []);
				if(!servers.length && (ep.episode_url||ep.url||ep.link)) servers=[{name:'Server 1', url:(ep.episode_url||ep.url||ep.link)}];
				list.push({ episode_number: String(num), episode_sort: extractNum(num), watch_servers: servers });
			}
			break;
		}
	}
	
	if(!list.length && (anime.latest_episode||anime['\u0622\u062e\u0631 \u062d\u0644\u0642\u0629']||anime['latest']||anime['last']||anime['\u0627\u062e\u0631 \u062d\u0644\u0642\u0629'])){
		var n = anime.latest_episode||anime['\u0622\u062e\u0631 \u062d\u0644\u0642\u0629']||anime['latest']||anime['last']||anime['\u0627\u062e\u0631 \u062d\u0644\u0642\u0629'];
		list.push({ episode_number: String(n), episode_sort: extractNum(n), watch_servers: [] });
	}
	
	// de-duplicate by episode_number string value
	var seen={};
	list = list.filter(function(e){ 
		var key=String(e.episode_number||''); 
		if(seen[key]) return false; 
		seen[key]=true; 
		return true; 
	});
	return list;
}

// Server Selection
function pickServer(servers){ 
	if(!Array.isArray(servers) || !servers.length) return '';
	const order = ['voe.sx','megamax','vk','videa','vidmoly','mega'];
	for(const pref of order){ 
		const s=servers.find(function(x){ 
			return (x.name||'').toLowerCase().includes(pref); 
		}); 
		if(s) return s.url; 
	}
	return servers[0].url;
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
            var episodes = extractEpisodesWithServers(anime);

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
