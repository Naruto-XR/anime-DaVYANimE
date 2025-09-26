$(document).ready(function(){
    
    $('[data-toggle="popover"]').popover({ html : true, container: 'body'});   
	
    // Search
    $("#showSearch").click(function(){
        $("#searchContent").fadeToggle();
    });
    $("#hideSearch").click(function(){
        $("#searchContent").fadeToggle();
    });
    
    $('.search-panel .dropdown-menu').find('a').click(function(e) {
		e.preventDefault();
		var param = $(this).attr("href").replace("#","");
		var concept = $(this).text();
		$('.search-panel span#search_concept').text(concept);
		$('.input-group #search_param').val(param);
	});
    
    // Main Menu
    var touch 	= $('#touch-menu');
    var menu 	= $('.menu');

    $(touch).on('click', function(e) {
        e.preventDefault();
        menu.slideToggle();
    });

    $(window).resize(function(){
        var w = $(window).width();
        if(w > 767 && menu.is(':hidden')) {
            menu.removeAttr('style');
        }
    });
    
    // Stop Video when navigating with tab
    $('#episode-watch-content a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var iframe = $(e.relatedTarget.hash).find('iframe'); 
        var src = iframe.attr('src');
        iframe.attr('src', '');
        iframe.attr('src', src);
    });
    
    //watch-fansubs-option
    $('.watch-fansubs-option a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        var iframe = $(e.relatedTarget.hash).find('iframe'); 
        var src = iframe.attr('src');
        iframe.attr('src', '');
        iframe.attr('src', src);
    });

    // Switch Servers
    $('#episode-servers li a').click(function (e) {
        var parentEl = e.target.parentNode;
        var serverUrl = e.target.getAttribute('data-ep-url');
        var teamIDContainer = $(e.target).closest('.hardsub-content').parent().attr('id');
        $('#'+teamIDContainer+'-episode-iframe').attr('src', '');
        $('#' + teamIDContainer + ' li').removeClass('active');
        $(parentEl).addClass('active');
        $('#'+teamIDContainer+'-episode-iframe').attr('src', serverUrl);
    });

    // Slider
    $('.owl-carousel-lucodeia-slider').owlCarousel({
        rtl: true,
        loop:true,
        margin:0,
        nav:false,
        autoplay: true,
        dots: true,
        items: 1
    });
    
    $('.owl-animes').owlCarousel({
        rtl:true,
        loop:false,
        navText: ['<i class="fa fa-chevron-right" aria-hidden="true"></i>','<i class="fa fa-chevron-left" aria-hidden="true"></i>'],
        margin:8,
        responsiveClass:true,
        responsive:{
            0:{
                items:2,
                nav:true
            },
            600:{
                items:4,
                nav:false
            },
            1000:{
                items:6,
                nav:true
            }
        }
    });
    
    $('.owl-episodes').owlCarousel({
        rtl:true,
        loop:false,
        navText: ['<i class="fa fa-chevron-right" aria-hidden="true"></i>','<i class="fa fa-chevron-left" aria-hidden="true"></i>'],
        margin:8,
        responsiveClass:true,
        responsive:{
            0:{
                items:2,
                nav:true
            },
            600:{
                items:4,
                nav:false
            },
            1000:{
                items:6,
                nav:true
            }
        }
    });
    
    $('.owl-pin-episodes').owlCarousel({
        rtl:true,
        loop:false,
        navText: ['<i class="fa fa-chevron-right" aria-hidden="true"></i>','<i class="fa fa-chevron-left" aria-hidden="true"></i>'],
        margin:4,
        responsiveClass:true,
        responsive:{
            0:{
                items:1,
                nav:true
            },
            600:{
                items:4,
                nav:false
            },
            1000:{
                items:4,
                nav:true
            }
        }
    });
    
    $('.owl-carousel-posts').owlCarousel({
        rtl:true,
        loop:false,
        navText: ['<i class="fa fa-chevron-right" aria-hidden="true"></i>','<i class="fa fa-chevron-left" aria-hidden="true"></i>'],
        margin:10,
        responsiveClass:true,
        responsive:{
            0:{
                items:1,
                nav:true
            },
            600:{
                items:2,
                nav:false
            },
            1000:{
                items:3,
                nav:true
            }
        }
    });
    

});


function getFilteredEpisode() {
    // Declare variables
    var input, filter, ul, li, a, i;
    input = document.getElementById('inputEpisode');
    filter = input.value.toUpperCase();
    ul = document.getElementById("DivEpisodesList");
    li = ul.getElementsByClassName('DivEpisodeContainer');

    // Loop through all list items, and hide those who don't match the search query
    for (i = 0; i < li.length; i++) {
        a = li[i].getElementsByTagName("a")[0];
        if (a.innerHTML.toUpperCase().indexOf(filter) > -1) {
            li[i].style.display = "";
        } else {
            li[i].style.display = "none";
        }
    }
}

function getFilteredEpisodePage() {
    // Declare variables
    var input, filter, ul, li, a, i;
    input = document.getElementById('inputEpisode');
    filter = input.value.toUpperCase();
    ul = document.getElementById("ULEpisodesList");
    li = ul.getElementsByTagName('li');

    // Loop through all list items, and hide those who don't match the search query
    for (i = 0; i < li.length; i++) {
        a = li[i].getElementsByTagName("a")[0];
        if (a.innerHTML.toUpperCase().indexOf(filter) > -1) {
            li[i].style.display = "";
        } else {
            li[i].style.display = "none";
        }
    }
}

// Scroll Bar
(function($){
$(window).load(function(){
  /* initialize scrollbar */
  $("#scroll-episodes").mCustomScrollbar({
    theme:"dark-3",
    scrollButtons:{enable:true}
  });
  /* insert twitter widget js in window load fn */
  !function(d,s,id){var js,fjs=d.getElementsByTagName(s)[0],p=/^http:/.test(d.location)?'http':'https';if(!d.getElementById(id)){js=d.createElement(s);js.id=id;js.src=p+"://platform.twitter.com/widgets.js";fjs.parentNode.insertBefore(js,fjs);}}(document,"script","twitter-wjs");
});
})(jQuery);

(function($){
$(window).load(function(){
  /* initialize scrollbar */
  $(".scroll-episodes-list").mCustomScrollbar({
    theme:"dark-3",
    scrollButtons:{enable:true}
  });
  /* insert twitter widget js in window load fn */
  !function(d,s,id){var js,fjs=d.getElementsByTagName(s)[0],p=/^http:/.test(d.location)?'http':'https';if(!d.getElementById(id)){js=d.createElement(s);js.id=id;js.src=p+"://platform.twitter.com/widgets.js";fjs.parentNode.insertBefore(js,fjs);}}(document,"script","twitter-wjs");
});
})(jQuery);
