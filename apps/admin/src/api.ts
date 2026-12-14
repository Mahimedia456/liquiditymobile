export type Identity={id:number;name:string;email:string;role:string;permissions?:string[]};
export type Session={token:string;expires_at:string;user:Identity};
export type Dashboard={users:number;active_users:number;suspended_users:number;administrators:number;activity:{id:number;action:string;created_at:string;name:string|null}[];as_of:string};
export class ApiError extends Error { constructor(public status:number,message:string){super(message);} }
export async function request<T>(path:string,token?:string,method='GET',body?:unknown):Promise<T>{
 const attachmentRequest=(method==='POST'&&path.startsWith('/group-chat/')&&path.endsWith('/messages')&&typeof body==='object'&&body!==null&&'attachment' in body&&Boolean(body.attachment))||/\/messages\/\d+\/(?:admin-file|file)$/.test(path);
 const ctrl=new AbortController();const timer=window.setTimeout(()=>ctrl.abort(),attachmentRequest?60000:12000);
 try{const response=await fetch(`/api/v1${path}`,{method,signal:ctrl.signal,cache:'no-store',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json'}:{}),...(token?{Authorization:`Bearer ${token}`}:{})},...(body?{body:JSON.stringify(body)}:{})});
 if(response.status===413)throw new ApiError(413,'Attachment exceeds the hosting request limit. Try a smaller file.');
 if(response.status===204)return undefined as T;
 let data:unknown;try{data=await response.json();}catch{throw new ApiError(response.status,'The API returned an invalid response. Check the Laravel server.');}
 if(!response.ok){const err=data as {message?:string};throw new ApiError(response.status,response.status===429?'Too many attempts. Try again shortly.':response.status>=500?'The API is unavailable. Check the local server.':err.message||'Request failed.');}
 return data as T;}finally{window.clearTimeout(timer);}
}
