<?php
function sl_icon(string $name): string {
 $paths=['chat'=>'M4 4h16v12H9l-5 4ZM8 8h8M8 12h5','spark'=>'m12 3 2.6 6.4L21 12l-6.4 2.6L12 21l-2.6-6.4L3 12l6.4-2.6Z','book'=>'M12 6v15M3 3c4 0 6 1 9 3 3-2 5-3 9-3v15c-4 0-6 1-9 3-3-2-5-3-9-3Z','pencil'=>'m4 15 11-11 5 5L9 20l-6 1ZM13 6l5 5','leaf'=>'M20 3C9 3 3 7 3 13c0 5 4 8 8 7 6-1 9-8 9-17ZM4 20 16 8','quiz'=>'M5 3h14v18H5ZM8 8l1 1 2-2m2 1h3M8 14l1 1 2-2m2 1h3','source'=>'M8 3h9l4 4v14H3V3Zm9 0v5h4M7 12h10M7 16h7','audio'=>'m3 10 4 0 5-5v14l-5-5H3Zm12-3c3 3 3 7 0 10m3-13c5 5 5 11 0 16'];
 return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.($paths[$name]??$paths['book']).'"/></svg>';
}
