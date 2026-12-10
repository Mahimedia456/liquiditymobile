// Pure helpers for the membership UI; server authorization and payment are separate.
export type VipPlan={id:number;name:string;description:string|null;price_minor:number;currency:string;duration_days:number};
export type VipSub={id:number;plan_name:string;price_minor:number;currency:string;status:string;ends_at:string};
export function validPlan(p:VipPlan){return Number.isSafeInteger(p.id)&&p.id>0&&typeof p.name==='string'&&p.name.trim().length>0&&Number.isSafeInteger(p.price_minor)&&p.price_minor>=0&&p.currency==='USD'&&Number.isSafeInteger(p.duration_days)&&p.duration_days>0;}
export function statusOf(s:VipSub,now=Date.now()){if(s.status==='active'){const end=Date.parse(s.ends_at);return !Number.isFinite(end)?'unknown':end<=now?'expired':'active';}return ['expired','cancelled','suspended','pending'].includes(s.status)?s.status:'unknown';}
export function comparable(plans:VipPlan[]){return plans.filter(validPlan).slice().sort((a,b)=>a.duration_days-b.duration_days||a.name.localeCompare(b.name));}
