import { test, expect, Page, APIRequestContext } from '@playwright/test';

async function link(request: APIRequestContext, email: string, subject?: string) {
  let result = '';
  await expect.poll(async () => {
    const data = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const message = (data.messages ?? []).find((m:any) => m.To.some((t:any) => t.Address === email) && (!subject || m.Subject === subject));
    if (!message) return false;
    const detail = await (await request.get('http://127.0.0.1:8025/api/v1/message/'+message.ID)).json();
    expect(detail.HTML).toContain('makeasite.gr');
    expect(detail.HTML).toContain('https://github.com/spaniakos/SecretSanta');
    expect(detail.HTML).toContain('cid:');
    result = (detail.HTML ?? '').match(/https?:\/\/[^"\s<]+\/login\/[a-f0-9]{64}/)?.[0] ?? '';
    return Boolean(result);
  }).toBe(true);
  return result;
}

test('Acceptance rehearsal: independent participants, odd/even draws, archive and privacy', async ({page,request,browser}, info) => {
  test.setTimeout(120000);
  const suffix = Date.now();
  const address = (name:string) => name+'-'+suffix+'@example.com';
  const shot = async (name:string) => {
    await page.screenshot({path:info.outputPath(name+'.png'),fullPage:true});
  };
  await page.goto('/');
  await expect(page.getByRole('link',{name:'Fork on GitHub'})).toBeVisible();
  await expect(page.getByRole('link',{name:'makeasite.gr'})).toBeVisible();
  await expect(page.getByRole('heading',{name:'Essential cookies only'})).toBeVisible();
  await shot('14-cookie-notice');
  await page.getByRole('button',{name:'Understood',exact:true}).click();
  await expect(page.getByRole('heading',{name:'Essential cookies only'})).toHaveCount(0);
  for (const [path,heading] of [['/terms','Terms and Conditions'],['/privacy','Privacy Policy'],['/cookies','Cookie Policy']]) {
    await page.goto(path);
    await expect(page.getByRole('heading',{name:heading,exact:true})).toBeVisible();
    await shot('legal-'+path.slice(1));
  }
  await page.goto('/');
  await shot('01-landing');
  await page.getByLabel('Email',{exact:true}).fill(address('owner'));
  await page.getByRole('button',{name:'Send me a magic link'}).click();
  const ownerLink = await link(request,address('owner'));
  await page.goto(ownerLink);
  await shot('02-confirmation');
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(page).toHaveURL(/\/groups$/);
  await shot('03-empty-dashboard');
  const groups: {url:string,names:string[]}[] = [];
  await page.getByRole('link',{name:'Create a group'}).click();
  await page.getByLabel('Group name',{exact:true}).fill('Shared registration');
  await page.getByLabel('Description',{exact:true}).fill('Disposable registration test');
  await page.getByRole('button',{name:'Create group',exact:true}).click();
  const sharedGroup = page.url();
  await page.getByRole('button',{name:'Generate invitation link'}).click();
  const sharedLink = await page.getByLabel('Group invitation link').inputValue();
  await shot('05-share-link');
  const joiner = await browser.newContext();
  const j = await joiner.newPage();
  await j.goto(sharedLink);
  await j.getByLabel('Email',{exact:true}).fill(address('joiner'));
  await j.getByRole('button',{name:'Send me a magic link'}).click();
  await j.goto(await link(request,address('joiner')));
  await j.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(j).toHaveURL(sharedLink);
  await j.screenshot({path:info.outputPath('06-join-page.png'),fullPage:true});
  await j.getByLabel('Name',{exact:true}).fill('New Guest');
  await j.getByRole('button',{name:'Join group',exact:true}).click();
  await expect(j).toHaveURL(sharedGroup);
  await j.screenshot({path:info.outputPath('07-joined.png'),fullPage:true});
  await page.reload();
  const row = page.locator('.members li').filter({hasText:'New Guest'});
  await row.getByRole('button',{name:'Remove participant'}).click();
  await shot('08-removed');
  expect((await j.goto(sharedLink))?.status()).toBe(403);
  await page.getByRole('button',{name:'Generate invitation link'}).click();
  expect((await j.goto(sharedLink))?.status()).toBe(404);
  await shot('09-regenerated');
  await joiner.close();
  await page.getByText('Edit group',{exact:true}).click();
  await page.locator('#edit_name').fill('Edited registration group');
  await page.locator('form[action$="/edit"]').getByRole('button',{name:'Save changes'}).click();
  await expect(page.getByRole('heading',{name:'Edited registration group'})).toBeVisible();
  await shot('10-edited');
  await page.locator('summary').filter({hasText:'Delete open group'}).click();
  await page.getByLabel('I confirm permanent deletion.').check();
  await page.getByRole('button',{name:'Delete open group'}).click();
  await expect(page).toHaveURL(/\/groups$/);
  await shot('11-deleted');
  for (const [title,names] of [['Odd Party',['Alice','Bob']],['Even Party',['Carol','Dave','Eve']]] as const) {
    await page.goto('/groups');
    await page.getByRole('link',{name:'Create a group'}).click();
    await page.getByLabel('Group name').fill(title);
    await page.getByLabel('Description').fill('Acceptance rehearsal with fictional participants');
    await page.getByLabel('Your display name (if participating)').fill('Alex');
    await page.getByLabel('Gift budget (EUR, optional)').fill('25');
    await page.getByLabel('Exchange date (optional)').fill('2026-12-24');
    await page.getByRole('button',{name:'Create group',exact:true}).click();
    const url = page.url();
    await expect(page.getByRole('button',{name:'Close and draw'})).toBeDisabled();
    for (const name of names) {
      await page.getByLabel('Name',{exact:true}).fill(name);
      await page.getByLabel('Email',{exact:true}).fill(address(name.toLowerCase()));
      await page.getByRole('button',{name:'Add and send invitation',exact:true}).click();
    }
    await shot(title+'-open');
    await page.getByLabel('I confirm that the group is final.').check();
    await page.getByRole('button',{name:'Close and draw'}).click();
    await expect(page.getByRole('button',{name:'Add and send invitation',exact:true})).toHaveCount(0);
    await shot(title+'-closed');
    await page.getByRole('button',{name:'Verify draw',exact:true}).click();
    await expect(page.getByRole('status')).toContainText('Draw verified: all '+(names.length+1)+' participants');
    await shot(title+'-integrity');
    await page.getByRole('button',{name:'Unwrap my recipient'}).click();
    const assignments = new Map<string,string>();
    assignments.set('Alex', (await page.locator('.recipient').innerText()).trim());
    await shot(title+'-reveal');
    await page.getByRole('button',{name:'I confirm my participation'}).click();
    await expect(page.getByRole('status')).toContainText('Participation confirmed.');
    await shot(title+'-owner-confirmed');
    for (const name of names) {
      const guest = await browser.newContext();
      const p = await guest.newPage();
      await p.goto(await link(request,address(name.toLowerCase()),'Your Secret Santa draw is ready'));
      await p.getByRole('button',{name:'Sign in',exact:true}).click();
      await expect(p).toHaveURL(url);
      await expect(p.getByRole('heading',{name:'Participation status'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Verify draw'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Remind unconfirmed participants'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Close and draw'})).toHaveCount(0);
      await expect(p.getByRole('button',{name:'Resend invitation'})).toHaveCount(0);
      await p.getByRole('button',{name:'Unwrap my recipient'}).click();
      assignments.set(name,(await p.locator('.recipient').innerText()).trim());
      if (name !== names[names.length-1]) {
        await p.getByRole('button',{name:'I confirm my participation'}).click();
        await expect(p.getByRole('status')).toContainText('Participation confirmed.');
      }
      await p.screenshot({path:info.outputPath(title+'-'+name+'-participant.png'),fullPage:true});
      await guest.close();
    }
    expect(new Set(assignments.values())).toEqual(new Set(assignments.keys()));
    for (const [giver,recipient] of assignments) {
      expect(giver).not.toBe(recipient);
      expect(assignments.get(recipient)).not.toBe(giver);
    }
    await page.reload();
    await expect(page.getByText(names.length+' / '+(names.length+1)+' Confirmed participants')).toBeVisible();
    await shot(title+'-pending');
    const before = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const beforeIds = new Set((before.messages ?? []).map((m:any)=>m.ID));
    await page.getByRole('button',{name:'Remind unconfirmed participants'}).click();
    await expect(page.getByRole('status')).toContainText('Reminders sent: 1. Failed: 0.');
    const pending = names[names.length-1];
    const reminder = await link(request,address(pending.toLowerCase()),'Please confirm your Secret Santa participation');
    const after = await (await request.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const newMessages = (after.messages ?? []).filter((m:any)=>!beforeIds.has(m.ID));
    expect(newMessages).toHaveLength(1);
    expect(newMessages[0].To.map((t:any)=>t.Address)).toEqual([address(pending.toLowerCase())]);
    await shot(title+'-reminder-sent');
    const remaining = await browser.newContext();
    const p = await remaining.newPage();
    await p.goto(reminder);
    await p.getByRole('button',{name:'Sign in',exact:true}).click();
    await expect(p).toHaveURL(url);
    await expect(p.locator('.recipient')).toHaveText(assignments.get(pending)!);
    await p.getByRole('button',{name:'I confirm my participation'}).click();
    await remaining.close();
    await page.reload();
    await expect(page.getByText((names.length+1)+' / '+(names.length+1)+' Confirmed participants')).toBeVisible();
    await expect(page.getByRole('button',{name:'Remind unconfirmed participants'})).toBeDisabled();
    await shot(title+'-all-confirmed');
    groups.push({url,names:[...names]});
  }
  await page.getByRole('button',{name:'Archive group'}).click();
  await expect(page.getByRole('heading',{name:'Archived groups'})).toBeVisible();
  await shot('04-archive');
  await page.getByRole('button',{name:'Sign out'}).click();
  const expired = await page.goto(ownerLink);
  expect(expired?.status()).toBe(410);
  await expect(page.getByRole('link',{name:'Request a new sign-in link'})).toBeVisible();
  await shot('12-expired-link');
  expect((await page.goto('/missing-page'))?.status()).toBe(404);
  await expect(page.getByRole('link',{name:'Fork on GitHub'})).toBeVisible();
  await shot('13-not-found');
});
