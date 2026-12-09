const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const fs = require('node:fs');
const vm = require('node:vm');

const collection = JSON.parse(fs.readFileSync('postman/jetinno-a5.postman_collection.json', 'utf8'));
const template = JSON.parse(fs.readFileSync('postman/jetinno-local.postman_environment.json', 'utf8'));
assert.equal(collection.item.length, 5);
assert.equal(template.values.find(v => v.key === 'jetinno_api_key').value, '');
const env = {jetinno_username: 'testname', jetinno_api_key: 'fixture-key', device_no: '44401', product_id: 'COFFEE1', product_name: 'Latte', amount_minor: '1000', notify_url: 'https://example.test/notify', utc_offset_minutes: '480'};
const collectionVars = {};
let body;
for (const item of collection.item) {
  const pm = {

    environment: {get: key => env[key]},
    collectionVariables: {get: key => collectionVars[key], set: (key, value) => {collectionVars[key] = value;}},
    request: {body: {update(value) {body = JSON.parse(value);}}},
  };
  // Newman injects a top-level `data` binding into the script scope.
  vm.runInNewContext('const data = {};\n' + item.event.find(e => e.listen === 'prerequest').script.exec.join('\n'), {pm, Date, Math, Number, String, Error, CryptoJS: {MD5: input => ({toString: () => crypto.createHash('md5').update(input, 'utf8').digest('hex')})}});
  assert.match(body.time, /^\d{14}$/);
  assert.equal(body.data.orderNo, collectionVars.order_no);
  assert.equal(body.data.orderAmount || body.data.refundAmount, '1000');
  assert.equal(JSON.stringify(body).includes('fixture-key'), false);
  const values = {...body.data, username: body.username, time: body.time};
  delete values.merchantNo;
  const canonical = Object.keys(values).sort().map(k => k + '=' + values[k]).join('&');
  const expected = crypto.createHash('md5').update(canonical + 'fixture-key').digest('hex').toUpperCase();
  assert.equal(body.sign, item.name.startsWith('0.') ? '0'.repeat(32) : expected);
}
assert.match(collectionVars.order_no, /^[A-Z0-9]{1,32}$/);
console.log('Postman collection checks passed (5 requests; stable order, A5 signatures and no embedded key).');
const qrItem = collection.item.find(i => i.name === '1. Request payment QR');
let visualized = '';
const responsePm = {
  test() {},
  response: {json: () => ({returnCode: 'SUCCESS', data: {qrCode: 'fixture-qr'}})},
  collectionVariables: {set: (key, value) => {collectionVars[key] = value;}},
  visualizer: {set: html => {visualized = html;}},
};
vm.runInNewContext(qrItem.event.find(e => e.listen === 'test').script.exec.join('\n'), {pm: responsePm, String});
assert.equal(collectionVars.last_qr_content, 'fixture-qr');
assert.match(visualized, /<svg/);
assert.match(visualized, /<path/);
console.log('QR visualizer check passed.');

for (const item of collection.item.slice(2)) {
  const pm = {environment:{get: key => env[key]},collectionVariables:{get:()=>''},request:{body:{update(){throw new Error('unexpected request');}}}};
  assert.throws(() => vm.runInNewContext(item.event.find(e => e.listen === 'prerequest').script.exec.join('\n'), {pm, Date, Math, Number, String, Error, CryptoJS:{MD5:()=>({toString:()=>''})}}), /Set order_no/);
}
console.log('Follow-up requests require an existing order.');
