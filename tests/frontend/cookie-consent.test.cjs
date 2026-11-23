const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const code = fs.readFileSync('public/js/cookie-consent.js', 'utf8');
function boot(saved) {
    const values = new Map([['upos_font_size', 'large']]);
    if (saved) values.set('system_cookie_consent', JSON.stringify(saved));
    const listeners = {};
    const nodes = {};
    let ready;
    const dialog = {open:false, querySelector(s) { return nodes[s] ||= {hidden:true, checked:false, focus(){}, addEventListener(e,fn){listeners[s+e]=fn;}}; }, addEventListener(){}, showModal(){this.open=true;}, close(){this.open=false;}};
    const context = {window:{dispatchEvent(){}}, document:{activeElement:null, addEventListener(e,fn){ready=fn;}, getElementById(){return dialog;},querySelectorAll(){return [];}}, localStorage:{getItem(k){return values.get(k)??null;},setItem(k,v){values.set(k,v);},removeItem(k){values.delete(k);}}, CustomEvent:class{}};
    vm.runInNewContext(code, context);
    ready();
    return {values, dialog, api:context.window.SystemConsent, click(s){listeners[s+'click']();}};
}
test('first visit blocks and clears optional storage before choice',()=>{
    const app=boot(); assert.equal(app.dialog.open,true); assert.equal(app.api.getPreference('upos_font_size'),null);
    app.api.setPreference('upos_font_size','small'); assert.equal(app.values.has('upos_font_size'),false);
});
test('accept enables preferences; reject revokes and removes them',()=>{
    const app=boot();app.click('[data-cookie-accept]');assert.equal(app.dialog.open,false);
    app.api.setPreference('upos_font_size','small');assert.equal(app.api.getPreference('upos_font_size'),'small');
    app.click('[data-cookie-reject]');assert.equal(app.api.preferences(),false);assert.equal(app.values.has('upos_font_size'),false);
    assert.equal(JSON.parse(app.values.get('system_cookie_consent')).preferences,false);
});
test('remembered rejection hides dialog; expired consent blocks preferences',()=>{
    const app=boot({version:1,preferences:false,savedAt:Date.now()});assert.equal(app.dialog.open,false);
    const old=boot({version:1,preferences:true,savedAt:1});assert.equal(old.dialog.open,true);assert.equal(old.api.preferences(),false);
});
