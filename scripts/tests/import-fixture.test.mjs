// tests/fixtures/library/library.json is what the export makes of the Markdown
// next to it, so the import tests read the format the export writes. After a
// change to the export or to those files, make it again with:
//
//   node scripts/export-library.mjs --library tests/fixtures/library/items --series tests/fixtures/library/series --out tests/fixtures/library/library.json
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { test } from 'node:test';
import { exportLibrary } from '../lib/export.mjs';
import { useCoachboard } from './helpers.mjs';

const cb = useCoachboard();
const DIR = new URL('../../tests/fixtures/library/', import.meta.url).pathname;
const AGAIN =
    'make it again: node scripts/export-library.mjs --library tests/fixtures/library/items --series tests/fixtures/library/series --out tests/fixtures/library/library.json';

test('the fixture of the import tests is what the export makes of its Markdown', async () => {
    const saved = JSON.parse(await readFile(`${DIR}library.json`, 'utf8'));
    const { errors, library } = await exportLibrary(
        { libraryDir: `${DIR}items`, seriesDir: `${DIR}series` },
        cb.current,
    );
    assert.deepEqual(errors, []);
    assert.deepEqual(library.series, saved.series, AGAIN);
    assert.deepEqual(
        library.items.map(({ slug }) => slug),
        saved.items.map(({ slug }) => slug),
        AGAIN,
    );
    // The same drawing can compress to other bytes elsewhere: compare the
    // boards a link opens, never the text of the links.
    for (const [i, item] of library.items.entries()) {
        const { link, ...fields } = item;
        const { link: savedLink, ...savedFields } = saved.items[i];
        assert.deepEqual(fields, savedFields, `${item.slug}: ${AGAIN}`);
        assert.ok(
            cb.current.sameBoard(
                await cb.current.decode(link),
                await cb.current.decode(savedLink),
            ),
            `${item.slug}: the link opens another board; ${AGAIN}`,
        );
    }
});
