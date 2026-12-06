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
    /* Sidebar brand: logo tile + business name on the theme colour */
    .kk-side-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 3.75rem; /* lines up with the 60px top bar */
        padding: 8px 14px;
        flex-shrink: 0;
        color: #fff;
        text-decoration: none;
        border-right: 1px solid color-mix(in srgb, var(--theme-700) 30%, transparent);
    }
    .kk-side-brand:hover,
    .kk-side-brand:focus { color: #fff; text-decoration: none; }
    .kk-side-brand:focus-visible { outline: 2px solid #fff; outline-offset: -4px; }
    .kk-side-brand-logo {
        display: inline-grid;
        place-items: center;
        flex: none;
        min-width: 42px;
        max-width: 104px;
        height: 42px;
        padding: 5px 7px;
        border-radius: 11px;
        background: #fff;
        box-shadow: 0 4px 12px -6px rgba(0, 0, 0, 0.45);
        overflow: hidden;
    }
    .kk-side-brand-logo img { display: block; max-width: 100%; max-height: 32px; object-fit: contain; }
    .kk-side-brand-logo.is-initials {
        width: 42px;
        padding: 0;
        color: var(--theme-800);
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -0.02em;
    }
    .kk-side-brand-text { display: flex; flex-direction: column; min-width: 0; gap: 2px; }
    .kk-side-brand-name {
        margin: 0;
        overflow: hidden;
        font-size: 15px;
        font-weight: 600;
        line-height: 1.25;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow-wrap: anywhere;
    }
    .kk-side-brand-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.72);
    }
    .kk-side-brand-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #4ade80;
        box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.25);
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

