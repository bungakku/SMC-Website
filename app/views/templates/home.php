<?php
/** Home page: renders the active home design (Admin → Appearance → Home page design; default Classic).
 *  @var array $page @var array $banners @var array $feed @var array $videos @var array $photos @var array $docs */
view('home/' . home_design_id(), compact('page', 'banners', 'feed', 'videos', 'photos', 'docs') + home_context());
