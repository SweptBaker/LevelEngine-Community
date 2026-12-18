<?php
declare(strict_types=1);
require_once __DIR__.'/campaign-icons.php';
require_once dirname(__DIR__).'/templates/default/symbols.php';

function lg_cause_section():array{
    $default=['title'=>'Nasze akcje','badge'=>'Zapowiedź','more'=>'Pozostałe akcje','count'=>1,'visible'=>true];
    $data=json_decode(setting('lg_campaign_display','{}'),true);
    return is_array($data)?array_replace($default,array_intersect_key($data,$default)):$default;
}
function lg_cause_settings(array $admin):void{
    if(!has_permission('manage_settings',$admin)||!csrf_ok())throw new InvalidArgumentException('Brak dostępu.');
    $count=filter_var($_POST['count']??null,FILTER_VALIDATE_INT);
    if(!in_array($count,[0,1,2,3,4,5],true))throw new InvalidArgumentException('Nieprawidłowa liczba kart.');
    $data=['visible'=>isset($_POST['visible']),'title'=>lgh_text('section_title',48),'badge'=>lgh_text('badge',24,true),'more'=>lgh_text('more',48),'count'=>$count];
    $pdo=db();$pdo->beginTransaction();
    try{
        set_setting('lg_campaign_display',json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        audit_log('hub.campaign.settings','site','campaigns');$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function lg_cause_icon(string $key):string{
    if($key==='heart')return '<svg width="48" height="44" viewBox="0 0 32 28" fill="none" shape-rendering="crispEdges">
<path fill="#9d183b" d="M2 7h3V4h8v3h6V4h8v3h3v10h-4v3h-4v3h-4v3h-4v-3h-4v-3H6v-3H2z"/>
<path fill="#ff395c" d="M2 5h3V2h8v3h2v2h2V5h2V2h8v3h3v9h-4v3h-4v3h-4v3h-4v-3h-4v-3H6v-3H2z"/>
<path fill="#ff9cab" d="M6 6h6v2H8v3H6z"/><path fill="#e8254a" d="M26 6h2v8h-4v3h-4v3h-4v-3h3v-3h4v-3h3z"/>
</svg>';
    return lg_pixel_icon($key);
}
function lg_cause_card(array $c,array $section,bool $preview=false):void{
    $soon=$c['stage']==='soon';$icon=$c['icon']??'logo';$logo=$c['logo']??'';
    $tag=$preview?'div':'a';?>
    <<?=$tag?> class="lg-cause lg-cause-<?=e($c['palette'])?>" <?php if(!$preview):?>href="<?=e($c['url'])?>" target="_blank" rel="noopener noreferrer"<?php endif;?>>
    <span class="cause-mark" aria-hidden="true"><?php if($icon==='logo'&&$logo):?><img alt="" src="<?=e($logo)?>"><?php elseif($preview&&$icon==='logo'):echo lg_symbol('cube');else:echo lg_cause_icon($icon);endif;?></span>
    <span class="cause-body"><small><?=e($section['title'].($soon&&$section['badge']!==''?' · '.$section['badge']:''))?></small>
    <strong><?=e($c['title']?:($preview?'Nazwa akcji':''))?></strong><span><?=e($c['description'])?></span></span>
    <span class="cause-go"><span><?=e($soon?$c['soon_cta']:$c['cta'])?></span><?=lg_symbol('out')?></span>
    <?php if(!$preview):?><span class="sr">Otwiera się w nowej karcie</span><?php endif;?>
    </<?=$tag?>>
    <?php
}
