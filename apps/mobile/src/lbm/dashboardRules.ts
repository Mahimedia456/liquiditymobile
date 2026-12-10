// Pure view-model helpers. No network or account state is retained here.
export type DashboardSubscription = {id:number;plan_name:string;status:string;ends_at:string};
export type DashboardCourse = {id:string;title:string;lessons:{id:string;title:string}[]};
export function firstName(name?:string|null):string {return name?.trim().split(/\s+/)[0] || 'Trader';}
export function activeMembership(items:DashboardSubscription[],now=Date.now()):DashboardSubscription|undefined {
 return items.filter(x=>x.status==='active'&&Number.isFinite(Date.parse(x.ends_at))&&Date.parse(x.ends_at)>now)
  .sort((a,b)=>Date.parse(b.ends_at)-Date.parse(a.ends_at))[0];
}
export function carouselIndex(index:number,direction:number,total:number){return total>0?((index+direction)%total+total)%total:0;}
export function expiryText(value:string){const time=Date.parse(value);return Number.isFinite(time)?new Date(time).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'}):'Unavailable';}
