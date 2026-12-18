<?php
declare(strict_types=1);
if(empty($hubFeedPins)){http_response_code(404);exit;}
$beforeFeed=max(0,(int)($_GET['feed_before']??0));
$feedQ=is_string($_GET['feed_q']??null)?mb_substr(trim($_GET['feed_q']),0,80):'';
$onlyPins=($_GET['pins']??null)==='1';
$managedFeed=lgh_db("SELECT p.id,p.body,p.pinned,u.username FROM lgh_posts p JOIN users u ON u.id=p.user_id WHERE p.hidden=0 AND (?=0 OR p.id<?) AND (?=0 OR p.pinned=1) AND (?='' OR LOCATE(?,p.body)>0 OR LOCATE(?,u.username)>0 OR LOCATE(?,u.display_name)>0) ORDER BY p.id DESC LIMIT 26",[$beforeFeed,$beforeFeed,(int)$onlyPins,$feedQ,$feedQ,$feedQ,$feedQ])->fetchAll();
$more=count($managedFeed)>25;if($more)array_pop($managedFeed);
?>
<section class="panel" id="feed-moderacja"><div class="panel-head"><div><h2>Przypięcia LevelFeed</h2><p>Przypięte wpisy trafiają na górę feedu.</p></div><a class="btn" href="/#feed">Otwórz LevelFeed</a></div><form class="actions" method="get" action="/admin/#feed-moderacja"><input type="hidden" name="tab" value="levelgamehub">
<label>Nick lub treść<input type="search" class="input" name="feed_q" value="<?=e($feedQ)?>" maxlength="80"></label>
<label><input name="pins" type="checkbox" value="1" <?=$onlyPins?'checked':''?>> Tylko przypięte</label><button class="btn primary">Filtruj</button>
<a class="btn" href="/admin/?tab=levelgamehub#feed-moderacja">Wyczyść</a></form><div class="pa-records">
<?php foreach($managedFeed as $entry):?><div class="pa-record"><div><a href="/hub/post/<?=(int)$entry['id']?>"><strong><?=e(excerpt($entry['body'],105)?:'Wpis #'.$entry['id'])?></strong></a><small><?=e($entry['username'])?><?=$entry['pinned']?' · Przypięty':''?></small></div><form method="post"><?=csrf_field()?><input type="hidden" name="feed_post" value="<?=(int)$entry['id']?>"><button class="btn" name="action" value="<?=$entry['pinned']?'hub_feed_unpin':'hub_feed_pin'?>"><?=$entry['pinned']?'Odepnij':'Przypnij'?></button></form></div><?php endforeach;if(!$managedFeed):?><p>Brak wpisów do wyświetlenia.</p><?php endif;?></div>
<?php if($more):?><a class="btn" href="<?=e(admin_url('levelgamehub',['feed_q'=>$feedQ,'pins'=>(int)$onlyPins,'feed_before'=>$managedFeed[24]['id']]))?>#feed-moderacja">Starsze posty</a><?php endif;?></section>
