// 03 — rebirth in the OWN tree: 30 spots below an ID complete it, its Level-4 spots
//      12..16 fund the rebirth. The rebirth ID is placed like a purchase (under the
//      owner's sponsor), pays the same 77.5% and has 4 empty levels of its own.
const h = require('../lib/helpers');

module.exports = async function () {
  console.log('\n=== 03 rebirth (own tree) ===');
  const ctx = await h.deploy();
  const { core, company } = ctx;
  const nodeOf = async (w) => core.activeNode(w.address, 1);
  const empty = async (id) => (await core.treeOf(id)).every((x) => x === 0n);

  const Root = await h.join(ctx, company, 'Root');
  const rootNode = await nodeOf(Root);
  const S = await h.join(ctx, Root, 'S'); // S sits under Root, left
  const sFirst = await nodeOf(S);
  const ds = [];
  for (let i = 1; i <= 25; i++) ds.push(await h.join(ctx, S, 'd' + i));
  let n = await core.getId(sFirst);
  h.ok(n.filled === 25n && n.l4 === 11n && n.fund === 0n, 'S: 25 spots, Level-4 spots 1..11 paid as cash, no fund yet');
  for (let i = 26; i <= 29; i++) ds.push(await h.join(ctx, S, 'd' + i));
  n = await core.getId(sFirst);
  h.ok(n.filled === 29n && n.fund === h.usd(ctx, 8), 'Level-4 spots 12..15: 4 x 20% = 8 USDT held as rebirth fund');
  h.ok((await core.totalFunds()) === h.usd(ctx, 8), 'totalFunds = 8');
  await h.solvent(ctx, 'with rebirth fund held');

  // 30th spot completes S -> rebirth ID in the same tx
  const d30 = await h.register(ctx, S, 'd30');
  const rc = await h.buy(ctx, d30, 1);
  const sNow = await nodeOf(S);
  const r = await core.getId(sNow);
  h.ok(sNow !== sFirst && r.cycle === 2n && h.events(ctx, rc, 'IdCreated').length === 2, 'S rebirth ID (cycle 2) created in the same tx');
  h.ok(r.parent === rootNode && r.side === 2n, "rebirth ID sits under S's sponsor Root (first empty spot: right)");
  h.ok(await empty(sNow), 'rebirth ID has 4 empty levels');
  const old = await core.getId(sFirst);
  h.ok(old.filled === 30n && old.fund === 0n && (await core.totalFunds()) === 0n, 'old S ID: 30/30, fund used');
  const pay = h.payouts(ctx, rc).filter((x) => x.ref === Number(sNow)).map((x) => h.name(ctx, x.to) + ':' + (x.kind === 1 ? 'D' : 'L' + x.level)).join(' ');
  h.ok(pay === 'Root:D Root:L1', "rebirth ID pays 40% to S's sponsor + levels to the IDs above", pay);
  await h.solvent(ctx, 'after S rebirth');

  // 31st direct of S -> the new ID; Root still earns from it (Level 2)
  const d31 = await h.register(ctx, S, 'd31');
  const rc31 = await h.buy(ctx, d31, 1);
  const p31 = h.payouts(ctx, rc31).filter((x) => x.kind <= 2).map((x) => h.name(ctx, x.to) + ':' + (x.kind === 1 ? 'D' : 'L' + x.level)).join(' ');
  h.ok(p31 === 'S:D S:L1 Root:L2', '31st direct goes under the rebirth ID: S 42.5%, Root 5%', p31);

  // team of the old tree stays and keeps earning: a direct of d1 goes under d1
  const e1 = await h.register(ctx, ds[14], 'e1'); // d15 = S Level 4 spot 1
  const rcE = await h.buy(ctx, e1, 1);
  h.ok((await core.getId(await nodeOf(e1))).parent === (await nodeOf(ds[14])), "d15's direct goes under d15 (old tree keeps growing)");
  h.ok(!h.payouts(ctx, rcE).some((x) => x.kind === 2 && x.to === S.address), 'old S ID is 5 levels up -> no level income');

  // Root itself completes (30 spots below it) -> company has no Slot 1 -> nobody above
  for (let i = 0; i < 40 && (await nodeOf(Root)) === rootNode; i++) await h.join(ctx, Root, 'r' + i);
  const rNow = await nodeOf(Root);
  const rn = await core.getId(rNow);
  h.ok(rNow !== rootNode && rn.parent === 0n && rn.top === rNow && rn.cycle === 2n, 'Root rebirth: nobody above -> top');
  h.ok((await core.members(S.address)).directs === 31n, 'rebirth IDs do not count as directs');
  const [, q] = await core.pending();
  h.ok(q === 0n, 'rebirth queue empty');
  await require('../lib/tree-model').check(ctx, h);
  await h.solvent(ctx, 'end of 03');
};
