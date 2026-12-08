@if ($product->image_path)
    <img class="produce-photo" src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" loading="lazy">
@else
<svg class="produce-art produce-art-{{ $product->illustration_key }}" viewBox="0 0 160 120" role="img" aria-label="{{ $product->name }}" xmlns="http://www.w3.org/2000/svg">
    @switch($product->illustration_key)
        @case('onion')
            <path d="M75 26C67 42 39 48 39 75c0 20 17 32 41 32s41-12 41-32c0-27-28-33-36-49-2-4-7-4-10 0Z" fill="#c88a3d"/>
            <path d="M79 36c-7 12-27 17-27 39 0 15 11 25 28 25s28-10 28-25c0-22-20-27-27-39-1-2-1-2-2 0Z" fill="#f3d9a1"/>
            <path d="M79 27c-7-9-8-16-5-23m11 24c3-10 10-17 18-21m-22 22C70 16 60 12 51 12" fill="none" stroke="#568750" stroke-linecap="round" stroke-width="7"/>
            <path d="M61 58c-5 9-7 19-4 27m42-28c5 8 7 17 5 25" fill="none" stroke="#fff4d8" stroke-linecap="round" stroke-width="4" opacity=".8"/>
            @break
        @case('potato')
            <path d="M25 67c2-20 23-38 48-36 17-12 47-3 57 16 16 28-6 55-32 58-26 11-68-2-73-25Z" fill="#c99a5c"/>
            <path d="M45 48c13-12 31-15 44-10m-44 47c13 10 34 15 51 8" fill="none" stroke="#e5c28d" stroke-linecap="round" stroke-width="7"/>
            <g fill="#855c36"><ellipse cx="46" cy="68" rx="3" ry="5"/><ellipse cx="76" cy="49" rx="3" ry="4"/><ellipse cx="108" cy="66" rx="3" ry="5"/><ellipse cx="82" cy="88" rx="3" ry="4"/></g>
            @break
        @case('carrot')
            <path d="M44 38 116 49 75 108c-4 6-13 3-12-4Z" fill="#ed8731"/>
            <path d="m78 37 1-24m8 26 16-22m-29 18L57 15" fill="none" stroke="#548746" stroke-linecap="round" stroke-width="8"/>
            <path d="m53 52 13 3m-20 10 12 3m21-9 12 2" stroke="#ffba65" stroke-linecap="round" stroke-width="4"/>
            @break
        @case('cucumber')
            <path d="M36 88c-11-8-9-28 1-43l40-30c13-9 32-6 42 5 11 12 9 31-3 42L76 93c-13 10-30 8-40-5Z" fill="#438347"/>
            <path d="m46 78 68-51" stroke="#77ae61" stroke-linecap="round" stroke-width="8"/>
            <g fill="#d2e6a3"><circle cx="49" cy="53" r="2"/><circle cx="66" cy="38" r="2"/><circle cx="83" cy="67" r="2"/><circle cx="102" cy="49" r="2"/><circle cx="69" cy="76" r="2"/><circle cx="94" cy="28" r="2"/></g>
            @break
        @case('broccoli')
            <path d="m69 69-2 39h27l-5-40Z" fill="#a5bb69"/>
            <path d="M48 75c-16-2-22-22-9-32-3-19 20-29 34-18 10-19 39-16 45 4 17 2 24 24 11 36-1 18-25 23-37 12-14 15-38 12-44-2Z" fill="#438346"/>
            <g fill="#70a95b"><circle cx="47" cy="47" r="14"/><circle cx="73" cy="34" r="16"/><circle cx="105" cy="43" r="18"/><circle cx="66" cy="62" r="17"/><circle cx="99" cy="65" r="17"/></g>
            @break
        @case('lettuce')
            <path d="M81 105c-8-14-12-27-10-42 2-17 12-31 26-40-2 18-3 31 4 45 7 15 9 26 4 38Z" fill="#e1edbb"/>
            <path d="M81 99C61 99 42 89 37 70c-4-16 5-30 20-36 1 17 10 26 22 32m-2 29c-23 5-44-4-49-20-5-14 3-25 15-30m42 45c18-4 36-17 34-33-2-12-13-20-26-20 2 13-1 23-10 32" fill="#78a95c" stroke="#5d914d" stroke-linejoin="round" stroke-width="4"/>
            <path d="m79 96-3-43m4 41 20-39m-20 40L52 64" fill="none" stroke="#b6ce83" stroke-linecap="round" stroke-width="3"/>
            @break
        @case('sweet-potato')
            <path d="M28 66c8-20 28-20 45-29 20-11 38-15 55 0 19 17 5 42-15 48-23 7-43 23-64 17-18-5-29-18-21-36Z" fill="#a94d39"/>
            <path d="M41 69c13-6 25-12 35-23m-24 47c15-6 25-15 37-22" fill="none" stroke="#d98661" stroke-linecap="round" stroke-width="7"/>
            @break
        @case('bell-pepper')
            <path d="M79 37c-10-17-35-9-39 9-5 24 7 52 23 57 10 3 14-6 19-6s10 9 20 6c17-5 29-34 23-57-5-18-30-26-42-9Z" fill="#d64f3f"/>
            <path d="M80 39c-2-12 2-22 11-29m-12 30c-9-8-17-8-23-4m26 5c8-9 17-10 24-5" fill="none" stroke="#4f8344" stroke-linecap="round" stroke-width="7"/>
            <path d="M49 54c-2 13 1 27 7 35" fill="none" stroke="#f08c69" stroke-linecap="round" stroke-width="5"/>
            @break
        @case('garlic')
            <path d="M78 34c-7-9-4-21 2-29 7 8 10 17 5 29 20 2 36 20 33 42-2 19-17 33-38 33S44 105 42 81c-2-23 15-44 36-47Z" fill="#efe6cd"/>
            <path d="M80 35c-5 18-9 45-4 72m8-72c10 17 13 43 7 71m-16-70C61 52 58 76 65 101" fill="none" stroke="#d6c9aa" stroke-linecap="round" stroke-width="4"/>
            <path d="M80 34c-5-10-3-20 2-29m0 29c5-12 14-18 24-19" fill="none" stroke="#638d4f" stroke-linecap="round" stroke-width="6"/>
            @break
        @case('banana')
            <path d="M34 39c17 34 43 49 74 39 9-3 15-9 20-17-3 24-19 43-41 46-31 4-57-18-68-54Z" fill="#efc947"/>
            <path d="M35 39c12 33 37 55 70 50m-72-58 6 8m88 22 4 6" fill="none" stroke="#d89c37" stroke-linecap="round" stroke-width="7"/>
            <path d="m31 35 7-4m87 30 7 3" stroke="#688047" stroke-linecap="round" stroke-width="6"/>
            @break
        @case('orange')
            <circle cx="80" cy="66" r="39" fill="#f29a32"/>
            <path d="M80 29c-4-10-1-18 5-25m-3 26c11-12 24-14 34-8-7 13-20 17-35 12" fill="#5f974d"/>
            <path d="M55 54c8-12 20-19 33-20" fill="none" stroke="#ffc15f" stroke-linecap="round" stroke-width="6"/>
            <circle cx="62" cy="76" r="2" fill="#ffd47a"/><circle cx="99" cy="83" r="2" fill="#ffd47a"/>
            @break
        @case('mango')
            <path d="M45 30c16-16 47-14 67 5 20 20 16 47-7 67-20 17-51 9-65-13-14-23-11-46 5-59Z" fill="#efa33d"/>
            <path d="M47 36c13-11 31-12 44-5 16 9 24 27 21 44-13-11-25-16-39-16-15 0-25-7-26-23Z" fill="#e55d47" opacity=".8"/>
            <path d="M86 24c4-12 13-18 26-18m-26 18c-10-10-20-12-30-8" fill="none" stroke="#5e914b" stroke-linecap="round" stroke-width="6"/>
            @break
        @case('apple')
            <path d="M80 42c-21-17-48-5-49 22-1 25 18 49 37 48 7 0 9-5 14-5s8 5 15 5c19 1 37-24 35-48-2-27-29-38-52-22Z" fill="#d94e45"/>
            <path d="M80 42c-2-12 2-22 10-31" fill="none" stroke="#725039" stroke-linecap="round" stroke-width="6"/>
            <path d="M87 25c12-12 26-12 35-7-7 14-19 19-35 13" fill="#5a934d"/>
            <path d="M47 64c2-8 7-13 14-16" fill="none" stroke="#f27f68" stroke-linecap="round" stroke-width="5"/>
            @break
        @case('tomato')
            <path d="M80 42c-23-19-52-4-52 23 0 25 21 46 52 46s52-21 52-46c0-27-29-42-52-23Z" fill="#df5144"/>
            <path d="m80 42 2-19 10 12 14-9-5 17 17 1-15 10m-23-12-11-13-2 16-17-4 10 15-16 8m36-22 1-20" fill="#5d934d" stroke="#5d934d" stroke-linejoin="round" stroke-width="5"/>
            <path d="M46 66c3-9 10-15 19-17" fill="none" stroke="#f27e6a" stroke-linecap="round" stroke-width="5"/>
            @break
        @case('strawberry')
            <path d="M39 44c13-13 31-14 41-5 10-9 28-8 41 5 1 28-20 56-41 67-21-11-42-39-41-67Z" fill="#db4f4b"/>
            <path d="M80 39c-8-13-20-17-31-13 4 11 15 16 31 16m0-3c8-13 20-17 31-13-4 11-15 16-31 16" fill="#578c4a"/>
            <g fill="#ffd579"><ellipse cx="57" cy="58" rx="2" ry="3"/><ellipse cx="78" cy="57" rx="2" ry="3"/><ellipse cx="99" cy="58" rx="2" ry="3"/><ellipse cx="67" cy="77" rx="2" ry="3"/><ellipse cx="90" cy="79" rx="2" ry="3"/><ellipse cx="79" cy="96" rx="2" ry="3"/></g>
            @break
        @default
            <path d="M80 106c-23-9-39-28-35-49 3-18 18-29 34-29-3 19 1 32 15 44 14 12 19 24 14 34Z" fill="#78a95c" stroke="#5d914d" stroke-width="4"/>
            <path d="M80 101 77 47" fill="none" stroke="#d4e4ae" stroke-linecap="round" stroke-width="4"/>
    @endswitch
</svg>
@endif
