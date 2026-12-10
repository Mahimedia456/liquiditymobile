import {useCallback,useState} from 'react';
import {View,Image,Pressable} from 'react-native';
import {useRouter,useLocalSearchParams,useFocusEffect} from 'expo-router';
import {Screen,Panel,Section,Label,Tile,GoldButton,openExternal} from '../../src/lbm/ui';
import {Segments} from '../../src/lbm/experience';
import {useData,State,Join,Catalog} from '../../src/lbm/connected';
import {useTheme} from '../../src/lbm/theme';
const channel='https://www.youtube.com/@liquiditybymurshid';
type Entry={id:string;title:string;status:'video'|'short'|'live'|'upcoming'|'replay'|'unknown'};
type Feed={entries:Entry[];total:number;page:number;per_page:number;synced_at:string|null};
const tabs=['Videos','Shorts','Live','Zoom'] as const;
export default function Live(){
 const r=useRouter(),{section}=useLocalSearchParams<{section?:string}>(),[tab,T]=useState<string>('Videos'),[page,P]=useState(1),{colors:c}=useTheme();
 const select=(v:string)=>{T(v);P(1);};
 const d=useData<Catalog>('/mobile/catalog',tab==='Zoom');
 const feed=useData<Feed>('/youtube?section='+tab.toLowerCase()+'&page='+page,tab!=='Zoom');
 useFocusEffect(useCallback(()=>{if(section==='zoom'||section==='upcoming'||section==='replays'){T(section==='zoom'?'Zoom':section==='upcoming'?'Live':'Videos');P(1);r.setParams({section:''});}},[section,r]));
 const sessions=(d.data?.sessions||[]).filter(v=>v.provider?.toLowerCase()==='zoom'&&Date.parse(v.starts_at||'')+Math.max(1,Number(v.duration_minutes)||60)*60000>Date.now()).sort((a,b)=>Date.parse(a.starts_at||'')-Date.parse(b.starts_at||''));
 const tabUrl=channel+(tab==='Shorts'?'/shorts':tab==='Live'?'/streams':'/videos');
 const entries=(feed.data?.entries||[]).filter(v=>/^[A-Za-z0-9_-]{11}$/.test(v.id));
 return <Screen tab title="Media Centre" refreshing={tab==='Zoom'?d.busy:feed.busy} onRefresh={()=>void (tab==='Zoom'?d.load():feed.load())}>
  <Segments items={[...tabs]} value={tab} onChange={select}/>
  {tab==='Zoom'?<><State {...d} retry={()=>void d.load()}/>{sessions.map(v=><Panel key={v.id}><Section>{v.title}</Section><Label>{new Date(v.starts_at||'').toLocaleString()}</Label><Join row={v}/></Panel>)}{!d.busy&&!d.error&&!sessions.length?<Panel><Label muted>No upcoming Zoom meeting is currently available for your account.</Label></Panel>:null}</>:<>
   <Tile title={tab==='Live'?'Open official live channel':'Browse on YouTube'} detail={tab==='Live'?'Check current broadcast status':'All channel uploads in this section'} icon="logo-youtube" onPress={()=>openExternal(tabUrl)}/>
   
   <State {...feed} retry={()=>void feed.load()}/>
   {!feed.busy&&!feed.error&&!entries.length?<Panel><Label muted>{feed.data?.synced_at?'No published items in this section.':'The channel catalog has not been synchronized yet. Open the official channel above.'}</Label></Panel>:null}
   {entries.map(v=><Pressable key={v.id} accessibilityRole="button" onPress={()=>openExternal(tab==='Shorts'?'https://www.youtube.com/shorts/'+v.id:'https://www.youtube.com/watch?v='+v.id)} style={{borderRadius:14,overflow:'hidden',borderWidth:1,borderColor:c.border,backgroundColor:c.card,flexDirection:tab==='Shorts'?'row':'column'}}><Image source={{uri:'https://i.ytimg.com/vi/'+v.id+'/hqdefault.jpg'}} style={{width:tab==='Shorts'?120:'100%',aspectRatio:tab==='Shorts'?9/16:16/9,backgroundColor:c.selected}} resizeMode="cover"/><View style={{padding:12,gap:5,flex:tab==='Shorts'?1:undefined,minWidth:0}}><Section>{v.title}</Section><Label muted>{v.status==='live'?'Live at last sync · verify on YouTube':v.status==='upcoming'?'Upcoming at last sync':v.status==='replay'?'Stream replay':v.status==='unknown'?'Stream · check status on YouTube':tab==='Shorts'?'Short':'Video'}</Label></View></Pressable>)}
   {feed.data&&feed.data.total>feed.data.per_page?<View style={{gap:8}}><Label muted>{`Page ${page} of ${Math.ceil(feed.data.total/feed.data.per_page)}`}</Label>{page>1?<GoldButton title="Previous page" onPress={()=>P(p=>p-1)}/>:null}{page*feed.data.per_page<feed.data.total?<GoldButton title="Next page" onPress={()=>P(p=>p+1)}/>:null}</View>:null}
   
  </>}

 </Screen>;
}
