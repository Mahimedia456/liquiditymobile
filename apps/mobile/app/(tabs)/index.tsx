import {useRouter} from 'expo-router';
import {View,Text,Pressable,Image,useWindowDimensions} from 'react-native';
import {Ionicons} from '@expo/vector-icons';
import {Screen,Section,Panel,Label,GoldButton,IconName,openExternal} from '../../src/lbm/ui';
import {useAccount,Notice} from '../../src/lbm/account';
import {verifiedCustomer} from '../../src/lbm/customerGroupRules';
import {useData} from '../../src/lbm/connected';
import {Hero} from '../../src/lbm/experience';
import {useTheme} from '../../src/lbm/theme';
import {firstName} from '../../src/lbm/dashboardRules';
const services:{title:string;icon:IconName;path:string}[]=[{title:'Trading Bot',icon:'hardware-chip-outline',path:'/bot'},{title:'Market Insights',icon:'stats-chart-outline',path:'/insights'},{title:'Media',icon:'play-circle-outline',path:'/(tabs)/live'},{title:'IB Groups',icon:'people-outline',path:'/(tabs)/learn'},{title:'VIP Groups',icon:'diamond-outline',path:'/(tabs)/vip'},{title:'Book appointment',icon:'calendar-outline',path:'/appointment'}];
type Feed={entries:{id:string;title:string}[]};
export default function Home(){const r=useRouter(),a=useAccount(),{colors:c}=useTheme(),{width,fontScale}=useWindowDimensions(),d=useData<Feed>('/youtube?section=videos&page=1');const verified=verifiedCustomer(a.user,a.token),notices=useData<Notice[]>('/inbox',verified);const announcement=verified&&Array.isArray(notices.data)?notices.data.find(x=>!x.read_at):undefined;const latest=d.data?.entries?.find(v=>/^[A-Za-z0-9_-]{11}$/.test(v.id));return <Screen tab title={`Welcome, ${firstName(a.user?.name)}.`} refreshing={d.busy||notices.busy} onRefresh={()=>{void d.load();void notices.load();}}>
 {a.error?<Panel><Label>{a.error}</Label><GoldButton title="Retry session" onPress={()=>void a.refresh().catch(()=>{})}/></Panel>:null}
 <Hero eyebrow="MARKET PERSPECTIVE" title="Trade with clarity." body="Education, discipline and perspective."/>
 {announcement?<Panel><Section>Latest announcement</Section><Label>{announcement.title}</Label><GoldButton title="View notification" onPress={()=>r.push('/notifications')}/></Panel>:null}<Section>Trading services</Section>
 <View style={{flexDirection:'row',flexWrap:'wrap',justifyContent:'space-between',rowGap:10}}>{services.map(x=><Pressable key={x.path} accessibilityRole="button" onPress={()=>r.push(x.path as never)} style={({pressed})=>({width:width<310||fontScale>1.6?'100%':'48.5%',minHeight:88,padding:13,borderWidth:1,borderColor:c.border,borderRadius:14,backgroundColor:c.card,gap:9,opacity:pressed ? .75 : 1})}><Ionicons name={x.icon} size={24} color={c.accent}/><Text style={{color:c.text,fontSize:14,fontWeight:'600'}}>{x.title}</Text></Pressable>)}</View>
 {latest?<><View style={{flexDirection:'row',alignItems:'center',justifyContent:'space-between',gap:10}}><Section>Latest from Murshid</Section><Pressable accessibilityRole="button" onPress={()=>r.push('/live')} style={{minHeight:44,justifyContent:'center'}}><Text style={{color:c.accent,fontWeight:'600'}}>View all</Text></Pressable></View><Pressable accessibilityRole="button" onPress={()=>openExternal('https://www.youtube.com/watch?v='+latest.id)} style={{flexDirection:'row',gap:12,alignItems:'center',padding:10,borderRadius:14,borderWidth:1,borderColor:c.border,backgroundColor:c.card}}><Image source={{uri:'https://i.ytimg.com/vi/'+latest.id+'/hqdefault.jpg'}} style={{width:Math.min(width*.32,120),aspectRatio:16/9,borderRadius:8,backgroundColor:c.selected}}/><View style={{flex:1,minWidth:0}}><Text numberOfLines={3} style={{color:c.text,fontSize:14,fontWeight:'600'}}>{latest.title}</Text><Label muted>Watch on YouTube</Label></View></Pressable></>:null}
 </Screen>}
