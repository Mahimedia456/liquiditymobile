export function mergeOlder<T extends {id:number}>(current:T[],older:T[]):T[]{const m=new Map<number,T>();for(const x of [...older,...current])if(Number.isSafeInteger(x.id)&&x.id>0)m.set(x.id,x);return [...m.values()].sort((a,b)=>b.id-a.id).slice(0,120);}
// Refresh replaces the visible newest page, including removed messages. Older cached pages are discarded rather than exposing moderated content.
export function mergeLatest<T extends {id:number}>(_current:T[],latest:T[]):T[]{return mergeOlder([],latest);}
export function unreadLabel(n:number|undefined):string{return Number.isSafeInteger(n)&&Number(n)>0?(Number(n)>99?'99+':String(n))+' unread':'';}
export function unreadIds(items:{id:number;read_at:string|null}[]):number[]{return [...new Set(items.filter(x=>!x.read_at&&Number.isSafeInteger(x.id)&&x.id>0).map(x=>x.id))].slice(0,200);}
