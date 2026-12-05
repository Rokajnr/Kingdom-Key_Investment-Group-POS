<link href="{{ asset('css/tailwind/app.css?v='.$asset_v) }}" rel="stylesheet">

@php
    $themeColor = session('business.theme_color', 'primary');
    $themeColorMap = config('theme_colors.colors');
    $tc = $themeColorMap[$themeColor] ?? $themeColorMap['primary'];
@endphp
<style>
    :root {
        --theme-700: {{ $tc['700'] }};
        --theme-800: {{ $tc['800'] }};
        --theme-900: {{ $tc['900'] }};
    }
    .theme-header-bg {
        background-image: linear-gradient(to right, var(--theme-800), var(--theme-900));
    }
    .theme-btn-bg {
        background-color: var(--theme-800);
    }
    .theme-btn-bg:hover {
        background-color: var(--theme-700);
    }
    .theme-btn-bg:active,
    .theme-btn-bg:focus,
    .theme-btn-bg:focus-visible {
        background-color: var(--theme-900);
        color: #fff;
        outline: 2px solid color-mix(in srgb, var(--theme-700) 40%, transparent);
        outline-offset: 0px;
    }
    .theme-logo-bg {
        background-color: var(--theme-800);
    }
    #side-bar a svg, #side-bar a i {
        color: #9ca3af;
    }
    #side-bar a:hover svg, #side-bar a:hover i,
    #side-bar a.theme-sidebar-active svg, #side-bar a.theme-sidebar-active i {
        color: var(--theme-700);
    }
    #side-bar .theme-sidebar-hover:hover,
    #side-bar .theme-sidebar-hover:active,
    #side-bar .theme-sidebar-hover:focus {
        background-color: color-mix(in srgb, var(--theme-700) 10%, transparent);
        color: var(--theme-700);
        outline: none;
    }
    #side-bar .theme-sidebar-active {
        background-color: color-mix(in srgb, var(--theme-700) 15%, transparent);
        color: var(--theme-700);
    }
    #side-bar .theme-sidebar-child-hover:hover,
    #side-bar .theme-sidebar-child-hover:active,
    #side-bar .theme-sidebar-child-hover:focus {
        color: var(--theme-700);
        outline: none;
    }
    #side-bar .theme-sidebar-child-active {
        color: var(--theme-700);
    }
</style>

<link rel="stylesheet" href="{{ asset('css/vendor.css?v='.$asset_v) }}">

@if( in_array(session()->get('user.language', config('app.locale')), config('constants.langs_rtl')) )
	<link rel="stylesheet" href="{{ asset('css/rtl.css?v='.$asset_v) }}">
@endif

@yield('css')

<!-- app css -->
<link rel="stylesheet" href="{{ asset('css/app.css?v='.$asset_v) }}">

@if(isset($pos_layout) && $pos_layout)
	<style type="text/css">
		.content{
			padding-bottom: 0px !important;
		}
	</style>
@endif
<style type="text/css">
	/*
	* Pattern lock css
	* Pattern direction
	* http://ignitersworld.com/lab/patternLock.html
	*/
	.patt-wrap {
	  z-index: 10;
	}
	.patt-circ.hovered {
	  background-color: #cde2f2;
	  border: none;
	}
	.patt-circ.hovered .patt-dots {
	  display: none;
	}
	.patt-circ.dir {
	  background-image: url("{{asset('/img/pattern-directionicon-arrow.png')}}");
	  background-position: center;
	  background-repeat: no-repeat;
	}
	.patt-circ.e {
	  -webkit-transform: rotate(0);
	  transform: rotate(0);
	}
	.patt-circ.s-e {
	  -webkit-transform: rotate(45deg);
	  transform: rotate(45deg);
	}
	.patt-circ.s {
	  -webkit-transform: rotate(90deg);
	  transform: rotate(90deg);
	}
	.patt-circ.s-w {
	  -webkit-transform: rotate(135deg);
	  transform: rotate(135deg);
	}
	.patt-circ.w {
	  -webkit-transform: rotate(180deg);
	  transform: rotate(180deg);
	}
	.patt-circ.n-w {
	  -webkit-transform: rotate(225deg);
	   transform: rotate(225deg);
	}
	.patt-circ.n {
	  -webkit-transform: rotate(270deg);
	  transform: rotate(270deg);
	}
	.patt-circ.n-e {
	  -webkit-transform: rotate(315deg);
	  transform: rotate(315deg);
	}
</style>
@if(!empty($__system_settings['additional_css']))
    {!! $__system_settings['additional_css'] !!}
@endif

