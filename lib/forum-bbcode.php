<?php
declare(strict_types=1);
require_once __DIR__.'/youtube.php';

final class ForumBbcode
{
    private const INLINE = [
        'b'=>'strong', 'i'=>'em', 'u'=>'u', 's'=>'s', 'strike'=>'s',
        'sub'=>'sub', 'sup'=>'sup', 'tt'=>'code',
    ];
    private const BLOCKS = [
        'p'=>'p', 'h1'=>'h2', 'h2'=>'h2', 'h3'=>'h3', 'h4'=>'h4', 'h5'=>'h5', 'h6'=>'h6',
    ];
    private const ALIGN = ['left','center','right','justify'];
    private const LISTS = ['list','ul','ol'];
    private const TABLE = [
        'table'=>['thead','tbody','tfoot','tr'],
        'thead'=>['tr'], 'tbody'=>['tr'], 'tfoot'=>['tr'],
        'tr'=>['th','td'],
    ];
    private const FONTS = [
        'arial'=>'Arial', 'verdana'=>'Verdana', 'tahoma'=>'Tahoma',
        'georgia'=>'Georgia', 'times new roman'=>'Times New Roman', 'courier new'=>'Courier New',
        'serif'=>'serif', 'sans-serif'=>'sans-serif', 'monospace'=>'monospace',
    ];

    public static function render(string $source): string
    {
        return self::renderNodes(self::parse(str_replace(["\r\n","\r"],"\n",$source)));
    }

    private static function parse(string $source): array
    {
        $tags = array_merge(array_keys(self::INLINE),array_keys(self::BLOCKS),self::ALIGN,self::LISTS,
            array_keys(self::TABLE),['*','li','th','td','url','email','img','video','youtube','audio','media',
                'quote','code','noparse','spoiler','color','size','font','align','hr','br']);
        $stack = [['tag'=>'','attr'=>'','open'=>'','children'=>[]]];
        $offset = 0;
        $pattern = '~\[(/)?([a-z][a-z0-9]*|\*)(?:[ \t]*=[ \t]*("[^"\n]{0,2048}"|\'[^\'\n]{0,2048}\'|[^\]\n]{1,2048}))?[ \t]*/?\]~i';
        while(preg_match($pattern,$source,$match,PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL,$offset)){
            [$token,$start] = $match[0];
            $last = array_key_last($stack);
            if($start>$offset)$stack[$last]['children'][]=substr($source,$offset,$start-$offset);
            $offset=$start+strlen($token);
            $tag=strtolower($match[2][0]);
            $closing=$match[1][0]!==null;
            $attr=trim($match[3][0]??'');
            if(strlen($attr)>=2&&in_array($attr[0],['"',"'"],true)&&str_ends_with($attr,$attr[0]))$attr=substr($attr,1,-1);

            if(!in_array($tag,$tags,true)||($closing&&$match[3][0]!==null)){
                $stack[$last]['children'][]=$token;
                continue;
            }
            if(!$closing&&in_array($tag,['code','noparse'],true)){
                $end=stripos($source,'[/'.$tag.']',$offset);
                if($end===false){
                    $stack[$last]['children'][]=substr($source,$start);
                    $offset=strlen($source);
                    break;
                }
                $stack[$last]['children'][]=['tag'=>$tag,'attr'=>$attr,'open'=>$token,
                    'close'=>substr($source,$end,strlen($tag)+3),'children'=>[substr($source,$offset,$end-$offset)]];
                $offset=$end+strlen($tag)+3;
                continue;
            }
            if(!$closing&&in_array($tag,['br','hr'],true)&&$match[3][0]===null){
                $stack[$last]['children'][]=['tag'=>$tag,'attr'=>'','open'=>$token,'close'=>'','children'=>[]];
                continue;
            }
            $isItem=in_array($tag,['*','li'],true);
            $parentTag=$stack[$last-1]['tag']??'';
            $autoCloseItem=in_array($stack[$last]['tag'],['*','li'],true)&&in_array($parentTag,self::LISTS,true)
                &&(($isItem&&!$closing)||($closing&&$tag===$parentTag));
            if($autoCloseItem){
                self::finish($stack,'');
                $last--;
            }
            if($closing&&$stack[$last]['tag']===$tag){
                self::finish($stack,$token);
            }elseif($closing||($isItem&&!in_array($stack[$last]['tag'],self::LISTS,true))||in_array($tag,['br','hr'],true)){
                $stack[$last]['children'][]=$token;
            }else{
                if($last>=40)return [$source];
                $stack[]=['tag'=>$tag,'attr'=>$attr,'open'=>$token,'children'=>[]];
            }
        }
        $last=array_key_last($stack);
        if($offset<strlen($source))$stack[$last]['children'][]=substr($source,$offset);
        while(count($stack)>1){
            $node=array_pop($stack);
            array_push($stack[array_key_last($stack)]['children'],$node['open'],...$node['children']);
        }
        return $stack[0]['children'];
    }

    private static function finish(array &$stack,string $close): void
    {
        $node=array_pop($stack);
        $node['close']=$close;
        $stack[array_key_last($stack)]['children'][]=$node;
    }

    private static function renderNodes(array $nodes,bool $inline=false): string
    {
        $html='';
        foreach($nodes as $node)$html.=is_string($node)?e($node):self::renderTag($node,$inline);
        return $html;
    }

    private static function renderTag(array $node,bool $inline): string
    {
        ['tag'=>$tag,'attr'=>$attr,'children'=>$children]=$node;
        if($tag==='code'){
            $language=preg_match('~^[a-z0-9_+#-]{1,24}$~iD',$attr)?' class="language-'.e($attr).'"':'';
            $code='<code'.$language.'>'.e($children[0]).'</code>';
            return $inline?$code:'<pre>'.$code.'</pre>';
        }
        if($tag==='noparse')return e($children[0]);
        if($tag==='br')return '<br>';
        if($tag==='hr')return $inline?'':'<hr>';

        if(in_array($tag,['url','email','img','video','youtube','audio','media'],true)){
            return self::renderMedia($node,$inline);
        }
        if(!$inline&&in_array($tag,self::LISTS,true)){
            $list=self::renderList($node);
            if($list!==null)return $list;
        }
        if(!$inline&&$tag==='table'){
            $table=self::tableChildren($tag,$children);
            if($table!==null)return '<div class="lf-bb-table" tabindex="0" role="region" aria-label="Tabela"><table>'.$table.'</table></div>';
        }

        $body=self::renderNodes($children,$inline);
        if(isset(self::INLINE[$tag])){
            $element=self::INLINE[$tag];
            return '<'.$element.'>'.$body.'</'.$element.'>';
        }
        if(isset(self::BLOCKS[$tag])){
            $element=self::BLOCKS[$tag];
            return $inline?$body:'<'.$element.'>'.$body.'</'.$element.'>';
        }
        if($tag==='quote'){
            return $inline?$body:'<blockquote><span>'.($attr===''?'Cytat':e(mb_substr($attr,0,80)).' napisał(a)').'</span>'.$body.'</blockquote>';
        }
        if($tag==='spoiler'){
            return $inline?$body:'<details class="lf-bb-spoiler"><summary>'.($attr===''?'Pokaż spoiler':e(mb_substr($attr,0,100))).'</summary><div>'.$body.'</div></details>';
        }
        $align=$tag==='align'?strtolower($attr):$tag;
        if(in_array($align,self::ALIGN,true)){
            return $inline?$body:'<div class="lf-bb-align-'.$align.'">'.$body.'</div>';
        }
        $style=match($tag){
            'color'=>preg_match('~^(?:#[0-9a-f]{3}|#[0-9a-f]{6}|[a-z]{1,24})$~iD',$attr)?'color:'.$attr:null,
            'size'=>self::fontSize($attr),
            'font'=>isset(self::FONTS[strtolower($attr)])?'font-family:'.self::FONTS[strtolower($attr)]:null,
            default=>null,
        };
        if($style!==null)return '<span style="'.e($style).'">'.$body.'</span>';
        return e($node['open']).$body.e($node['close']);
    }

    private static function renderList(array $node): ?string
    {
        $items='';
        foreach($node['children'] as $item){
            if(is_string($item)&&trim($item)==='')continue;
            if(is_string($item)||!in_array($item['tag'],['*','li'],true))return null;
            $items.='<li>'.self::renderNodes($item['children']).'</li>';
        }
        if($items==='')return null;
        $type=$node['attr'];
        $tag=$node['tag']==='ol'||($node['tag']==='list'&&$type!=='')?'ol':'ul';
        $attr='';
        if($tag==='ol'){
            if(in_array($type,['a','A','i','I'],true))$attr=' type="'.$type.'"';
            elseif(ctype_digit($type)&&strlen($type)<=3&&(int)$type>1)$attr=' start="'.(int)$type.'"';
        }
        return '<'.$tag.$attr.'>'.$items.'</'.$tag.'>';
    }

    private static function tableChildren(string $parent,array $children): ?string
    {
        $html='';
        foreach($children as $child){
            if(is_string($child)&&trim($child)==='')continue;
            if(is_string($child)||!in_array($child['tag'],self::TABLE[$parent],true))return null;
            $tag=$child['tag'];
            $cell=in_array($tag,['th','td'],true);
            $body=$cell?self::renderNodes($child['children']):self::tableChildren($tag,$child['children']);
            if($body===null)return null;
            $html.='<'.$tag.'>'.$body.'</'.$tag.'>';
        }
        return $html!==''?$html:null;
    }

    private static function fontSize(string $attr): ?string
    {
        if(!preg_match('~^([0-9]{1,3})(%|px)?$~iD',$attr,$match))return null;
        $size=(int)$match[1];
        $unit=strtolower($match[2]??'');
        if($unit==='px')return $size>=8&&$size<=48?'font-size:'.$size.'px':null;
        if($unit===''&&$size>=1&&$size<=7)$size=[1=>75,2=>90,3=>100,4=>120,5=>150,6=>175,7=>200][$size];
        return $size>=50&&$size<=200?'font-size:'.$size.'%':null;
    }

    private static function webUrl(string $value,bool $local=false): ?string
    {
        $value=trim($value);
        if($value===''||strlen($value)>2048||str_contains($value,'\\')
            ||preg_match('~[\x00-\x20\x7f<>"\']~',$value))return null;
        if($local&&str_starts_with($value,'/')&&!str_starts_with($value,'//'))return $value;
        if($local&&str_starts_with($value,'#'))return $value;
        if(strncasecmp($value,'www.',4)===0)$value='https://'.$value;
        if(!preg_match('~^https?://~i',$value))return null;
        $parts=parse_url($value);
        return !empty($parts['host'])&&!isset($parts['user'])&&!isset($parts['pass'])?$value:null;
    }

    private static function renderMedia(array $node,bool $inline): string
    {
        ['tag'=>$tag,'attr'=>$attr,'children'=>$children]=$node;
        $content=count($children)===1&&is_string($children[0])?trim($children[0]):'';
        $body=self::renderNodes($children,true);
        $fallback=e($node['open']).$body.e($node['close']);
        switch($tag){
            case 'url':
                $url=self::webUrl($attr!==''?$attr:$content,true);
                return !$inline&&$url!==null?self::link($url,$body):($inline?$body:$fallback);
            case 'email':
                $email=$attr!==''?$attr:$content;
                if($inline)return $body;
                if(!filter_var($email,FILTER_VALIDATE_EMAIL))return $fallback;
                return self::link('mailto:'.str_replace('%40','@',rawurlencode($email)),$body);
            case 'img':
                $url=self::webUrl($content,true);
                if($url===null||str_starts_with($url,'#'))return $fallback;
                $dimensions='';
                if(preg_match('~^([1-9][0-9]{0,3})x([1-9][0-9]{0,3})$~iD',$attr,$match)){
                    $dimensions=' width="'.min(1600,(int)$match[1]).'" height="'.min(1600,(int)$match[2]).'"';
                }
                return '<img class="lf-bb-image" src="'.e($url).'" alt="Obraz dodany do wpisu" loading="lazy" decoding="async" referrerpolicy="no-referrer"'.$dimensions.'>';
            case 'youtube':
                $video=le_youtube_video($content);
                if(!$video)return $fallback;
                return $inline?$body:le_youtube_markup($video);
            default:
                $url=self::webUrl($content,true);
                if($url===null||str_starts_with($url,'#'))return $fallback;
                if($inline)return $body;
                $extension=strtolower(pathinfo((string)parse_url($url,PHP_URL_PATH),PATHINFO_EXTENSION));
                if($tag==='video'&&in_array($extension,['mp4','webm','ogv'],true)){
                    return '<video class="lf-bb-player" controls playsinline preload="none" src="'.e($url).'"></video>';
                }
                if($tag==='audio'&&in_array($extension,['mp3','ogg','opus','wav','m4a'],true)){
                    return '<audio class="lf-bb-player" controls preload="none" src="'.e($url).'"></audio>';
                }
                return self::link($url,$body);
        }
    }

    private static function link(string $url,string $body): string
    {
        return '<a class="lf-bb-link" href="'.e($url).'" rel="ugc nofollow">'.($body!==''?$body:e($url)).'</a>';
    }
}
