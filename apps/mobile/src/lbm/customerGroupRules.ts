export type Kind='ib'|'vip';
export type CommunityGroup={id:number;kind:Kind;name:string;description:string|null;posting_mode:'admin_only'|'everyone'|'selected'};
export type GroupPage={eligible:boolean;groups:{data:CommunityGroup[];current_page:number;last_page:number}};
export type GroupState='guest'|'loading'|'error'|'locked'|'allowed';
export function verifiedCustomer(user:{role:string;status:string;email_verified_at:string|null}|null,token:string|null){return Boolean(token&&user?.role==='customer'&&user.status==='active'&&user.email_verified_at);}
export function accessState(verified:boolean,busy:boolean,error:string,data:GroupPage|null):GroupState{
 if(!verified)return 'guest';if(busy)return 'loading';if(error||!data||typeof data.eligible!=='boolean'||!Array.isArray(data.groups?.data))return 'error';return data.eligible?'allowed':'locked';
}
export function visibleGroups(state:GroupState,data:GroupPage|null,kind:Kind):CommunityGroup[]{if(state!=='allowed'||!data)return [];const seen=new Set<number>();return data.groups.data.filter(g=>{if(!g||g.kind!==kind||!Number.isSafeInteger(g.id)||g.id<=0||typeof g.name!=='string'||!g.name.trim()||seen.has(g.id))return false;seen.add(g.id);return true;});}
export function ibStatus(apps:{status:string}[]):'review'|'suspended'|'rejected'|'new'|'approved'{if(apps.some(x=>x.status==='approved'))return 'approved';if(apps.some(x=>x.status==='pending'||x.status==='needs_info'))return 'review';if(apps.some(x=>x.status==='suspended'))return 'suspended';if(apps.some(x=>x.status==='rejected'))return 'rejected';return 'new';}
