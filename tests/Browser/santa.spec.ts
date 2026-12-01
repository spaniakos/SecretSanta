import { test, expect, Page, APIRequestContext } from '@playwright/test';

async function linkFor(request: APIRequestContext, email: string) {
  let link = '';
  await expect.poll(async () => {
    const response = await request.get('http://127.0.0.1:8025/api/v1/messages');
    const data = await response.json();
    const message = (data.messages ?? []).find((m:any) => m.To.some((t:any) => t.Address === email));
    if (!message) return false;
    const detail = await (await request.get('http://127.0.0.1:8025/api/v1/message/'+message.ID)).json();
    link = (detail.HTML ?? '').match(/https?:\/\/[^"\s<]+\/login\/[a-f0-9]{64}/)?.[0] ?? '';
    return Boolean(link);
  }).toBe(true);
  return link;
}
async function login(page: Page, request: APIRequestContext, email: string) {
  await page.goto('/');
  await page.getByLabel('Email', {exact:true}).fill(email);
  await page.getByRole('button',{name:'Send me a magic link'}).click();
  await expect(page.getByRole('status')).toBeVisible();
  await page.goto(await linkFor(request,email));
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(page).toHaveURL(/\/groups$/);
}
async function noOverflow(page: Page) {
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
}
test('TEST-04 full SMTP login, create, append, close, reveal and invitation journey',async ({page,request,browser},info)=>{
  const suffix=info.project.name+'-'+Date.now();
  const owner='owner-'+suffix+'@example.com';
  const alice='alice-'+suffix+'@example.com';
  const bob='bob-'+suffix+'@example.com';
  await login(page,request,owner);
  await noOverflow(page);
  await page.getByRole('link',{name:'Create a group'}).click();
  await page.getByLabel('Group name').fill('Christmas '+suffix);
  await page.getByLabel('Description').fill('Annual Christmas party');
  await page.getByRole('button',{name:'Create group',exact:true}).click();
  const groupUrl=page.url();
  for(const [name,email] of [['Alice',alice],['Bob',bob]]) {
    await page.getByLabel('Name',{exact:true}).fill(name);
    await page.getByLabel('Email',{exact:true}).fill(email);
    await page.getByRole('button',{name:'Add and send invitation',exact:true}).click();
  }
  const invitation=await linkFor(request,alice);
  const anonymous=await browser.newContext();
  const outsider=await anonymous.newPage();
  await outsider.goto(groupUrl);
  await expect(outsider).toHaveURL(/\/$/);
  await anonymous.close();
  await page.getByLabel('I confirm that the group is final.').check();
  await page.getByRole('button',{name:'Close and draw'}).click();
  await expect(page.getByRole('button',{name:'Add and send invitation',exact:true})).toHaveCount(0);
  await page.getByRole('button',{name:'Unwrap my recipient'}).click();
  await expect(page.locator('.recipient')).toHaveText(/Alice|Bob/);
  await page.getByRole('button',{name:'I confirm my participation'}).click();
  await expect(page.getByRole('status')).toContainText('Participation confirmed.');
  await page.getByRole('button',{name:'Verify draw'}).click();
  await expect(page.getByRole('status')).toContainText('Draw verified: all 3 participants');
  await noOverflow(page);
  const guest=await browser.newContext({viewport:page.viewportSize()!});
  const participant=await guest.newPage();
  await participant.goto(invitation);
  await participant.getByRole('button',{name:'Sign in',exact:true}).click();
  await participant.goto(groupUrl);
  await participant.getByRole('button',{name:'Unwrap my recipient'}).click();
  await expect(participant.locator('.recipient')).toBeVisible();
  await participant.getByRole('button',{name:'I confirm my participation'}).click();
  await expect(participant.getByRole('status')).toContainText('Participation confirmed.');
  await expect(participant.getByRole('heading',{name:'Participation status'})).toHaveCount(0);
  await noOverflow(participant);
  await guest.close();
  await page.getByRole('button',{name:'Sign out'}).click();
  await expect(page).toHaveURL(/\/$/);
});
test('UX-01 Greek locale, keyboard focus and layout',async ({page})=>{
  await page.goto('/');
  await page.keyboard.press('Tab');
  await expect(page.locator('.skip')).toBeFocused();
  await page.getByRole('button',{name:'ΕΛ'}).click();
  await expect(page.getByRole('heading',{name:'Ας ξεκινήσει η μαγεία!'})).toBeVisible();
  await expect(page.locator('html')).toHaveAttribute('lang','el');
  await noOverflow(page);
});

test('LEGAL-02 floating cookie notice is viewport anchored and dismissible',async ({page})=>{
  await page.goto('/');
  const notice=page.locator('.cookie-notice');
  await expect(notice).toBeVisible();
  await expect(notice).toHaveCSS('position','fixed');
  const bounds=await notice.boundingBox();
  const viewport=page.viewportSize()!;
  expect(bounds).not.toBeNull();
  expect(bounds!.x).toBeGreaterThanOrEqual(0);
  expect(bounds!.x+bounds!.width).toBeLessThanOrEqual(viewport.width+1);
  expect(viewport.height-bounds!.y-bounds!.height).toBeLessThanOrEqual(32);
  await page.evaluate(()=>window.scrollTo(0,document.documentElement.scrollHeight));
  expect((await notice.boundingBox())!.y).toBeCloseTo(bounds!.y,0);
  await notice.getByRole('button',{name:'Understood',exact:true}).click();
  await expect(notice).toHaveCount(0);
  await page.reload();
  await expect(notice).toHaveCount(0);
  await expect(page.getByRole('link',{name:'Cookie settings'})).toBeVisible();
});
