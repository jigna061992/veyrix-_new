// 02 — OWN tree (PDF section 3, client decision 2026-12-20): a new ID sits under its
//      sponsor, first empty spot top -> bottom, left -> right. Levels = the 4 IDs above.
//      Sponsor without the slot -> the nearest upline that has it (tree place + levels);
//      the 40% still goes to the sponsor.
const h = require('../lib/helpers');

module.exports = async function () {
  console.log('\n=== 02 own tree / levels / sponsor without slot ===');
  const ctx = await h.deploy();
  const { core, company } = ctx;
  const nodeOf = async (w, slot = 1) => core.activeNode(w.address, slot);
  const owner = async (id) => (id === 0n ? '--' : h.name(ctx, (await core.getId(id)).owner));
  const tree = async (w, n, slot = 1) => (await Promise.all((await core.treeOf(await nodeOf(w, slot))).slice(0, n).map(owner))).join(' ');
  const split = (rc) => h.payouts(ctx, rc).filter((x) => x.kind <= 2).map((x) => h.name(ctx, x.to) + ':' + (x.kind === 1 ? 'D' : 'L' + x.level)).join(' ');
  const add = async (sponsor, label) => {
    const w = await h.register(ctx, sponsor, label);
    return [w, split(await h.buy(ctx, w, 1))];
  };
  const eq = (got, want, msg) => h.ok(got === want, msg, got);

  // PDF example: 2 directs on Level 1, the third under Person 1 (Level 2)
  const [Root, s0] = await add(company, 'Root');
  eq(s0, 'company:D', 'Root: nobody above -> only 40% direct');
  const [P1, s1] = await add(Root, 'P1');
  eq(s1, 'Root:D Root:L1', 'P1: Root gets 40% + 2.5%');
  const [P2, s2] = await add(Root, 'P2');
  eq(s2, 'Root:D Root:L1', 'P2: Root gets 40% + 2.5%');
  const [P3, s3] = await add(Root, 'P3');
  eq(s3, 'Root:D P1:L1 Root:L2', 'P3 (third direct) under P1: Root gets 40% + 5%, P1 2.5%');
  eq(await tree(Root, 6), 'P1 P2 P3 -- -- --', "Root's tree");

  // client's case: a chain of directs, each under its own sponsor
  const [A, sa] = await add(P2, 'A');
  eq(sa, 'P2:D P2:L1 Root:L2', 'A under its sponsor P2 (not next to P3)');
  const [B, sb] = await add(A, 'B');
  eq(sb, 'A:D A:L1 P2:L2 Root:L3', 'B under A: A 42.5%, P2 5%, Root 10%');
  const [C, sc] = await add(B, 'C');
  eq(sc, 'B:D B:L1 A:L2 P2:L3 Root:L4', 'C under B: B 42.5%, A 5%, P2 10%, Root 20%');
  eq(await tree(A, 6), 'B -- C -- -- --', "A's own tree shows B and C");
  const lastBuy = (await core.queryFilter(core.filters.Payout())).filter((e) => e.args.ref === 7n && e.args.kind <= 2n);
  h.ok(lastBuy.reduce((s, e) => s + e.args.gross, 0n) === h.usd(ctx, 7.75), 'a purchase with 4 uplines pays exactly 77.5%');
  const [, sd] = await add(C, 'D');
  eq(sd, 'C:D C:L1 B:L2 A:L3 P2:L4', 'D under C: Root is 5 levels up -> nothing');
  const [, se] = await add(A, 'E');
  eq(se, 'A:D A:L1 P2:L2 Root:L3', 'second direct of A -> right of A');

  // Slot 2: Root has it; P2 and A do not; B buys it
  await h.buy(ctx, Root, 2);
  const rc = await h.buy(ctx, B, 2);
  eq(split(rc), 'A:D Root:L1', "B Slot 2: sponsor A and its sponsor P2 have no Slot 2 -> Root's tree, Root Level 1; 40% stays with sponsor A");
  eq(await tree(Root, 2, 2), 'B --', "Root's Slot 2 tree");
  const rc2 = await h.buy(ctx, A, 2);
  eq(split(rc2), 'P2:D Root:L1', 'A buys Slot 2 later -> its own place under Root; B stays where it is');
  const rc3 = await h.buy(ctx, C, 2);
  eq(split(rc3), 'B:D B:L1 Root:L2', "C Slot 2: sponsor B has it -> under B");
  eq(await tree(Root, 6, 2), 'B A C -- -- --', "Root's Slot 2 tree");
  const [, e2] = [null, await h.register(ctx, A, 'E2')];
  await h.buy(ctx, e2, 1);
  eq(split(await h.buy(ctx, e2, 2)), 'A:D A:L1 Root:L2', "A's new direct in Slot 2 -> under A now");

  const pl = await core.placeFor((await h.register(ctx, P3, 'Z')).address, 1);
  h.ok(pl.parent === (await nodeOf(P3)) && pl.side === 1n, 'placeFor(): next ID of Z would sit left under P3');

  const Y = await h.join(ctx, company, 'Y');
  const y = await core.getId(await nodeOf(Y));
  h.ok(y.top === (await nodeOf(Y)) && y.parent === 0n, 'company direct while company has no Slot 1 -> nobody above');
  await require('../lib/tree-model').check(ctx, h);
  await h.solvent(ctx, 'end of 02');

  // The 17 test members of the live testnet site (same sponsors, same order) under the new rule
  console.log('  --- live test members replayed ---');
  const live = await h.deploy();
  const sp = { 454012: 0, 143010: 454012, 942037: 143010, 620148: 454012, 214350: 620148, 971260: 454012, 208407: 143010, 273275: 620148, 698767: 971260,
    483959: 454012, 381222: 454012, 191118: 454012, 770379: 454012, 419415: 770379, 167981: 419415, 383960: 167981 };
  const order = [454012, 143010, 942037, 620148, 214350, 971260, 208407, 273275, 698767, 483959, 381222, 191118, 770379, 419415, 167981, 383960];
  const m = { 0: live.company };
  const line = {};
  for (const id of order) {
    m[id] = await h.register(live, m[sp[id]], String(id));
    line[id] = h.payouts(live, await h.buy(live, m[id], 1)).filter((x) => x.kind <= 2)
      .map((x) => h.name(live, x.to) + ':' + (x.kind === 1 ? 'D' : 'L' + x.level)).join(' ');
    console.log('  ' + id + ' -> ' + line[id]);
  }
  h.ok(line[167981].startsWith('419415:D 419415:L1 770379:L2'), '167981 joins: 419415 gets 42.5%, 770379 gets 5%');
  h.ok(line[383960].startsWith('167981:D 167981:L1 419415:L2 770379:L3'), '383960 joins: 167981 42.5%, 419415 5%, 770379 10%');
};
