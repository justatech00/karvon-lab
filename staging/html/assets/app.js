// Karvon internal staging dashboard loader (build 2024.11-staging)
// minified+obfuscated by build pipeline — do not edit by hand
var _0x4b2a=["aHR0cDovL2FwaS5rYXJ2b24ubG9jYWw=","L2FwaS92Mi9zaGlwbWVudHM=","a3J2X2xpdmVfOGYyYTljM2U3YjFkNDA2Zg==","GET","X-Api-Key","application/json"];
function _0xd(_0x1){return atob(_0x1);}
(function(){
  var _a=_0xd(_0x4b2a[0]),_b=_0xd(_0x4b2a[1]),_k=_0xd(_0x4b2a[2]);
  var _u=_a+_b+"?ref=KRV1001";
  function _load(){
    try{
      var x=new XMLHttpRequest();
      x.open(_0x4b2a[3],_u,true);
      x.setRequestHeader(_0x4b2a[4],_k);
      x.onreadystatechange=function(){
        if(x.readyState===4){
          var el=document.getElementById("feed");
          if(el){el.textContent=(x.status===200)?x.responseText:"[staging] api unreachable from browser — backend only";}
        }
      };
      x.send();
    }catch(e){}
  }
  if(document.readyState!=="loading"){_load();}else{document.addEventListener("DOMContentLoaded",_load);}
})();
