import fsPromises from 'node:fs/promises';
import path from 'node:path';

// The control panel scripts translate with Craft.t('formie', …), which only finds messages the page has registered.
// Collect every message written into a Craft.t() or t() call, and every other string in their source that is a key
// in Formie's English translations, such as tab labels kept in arrays, so the PHP side can register just those.
const SOURCE_EXTENSIONS = new Set(['.js', '.jsx', '.ts', '.tsx', '.mjs']);
const STRING_LITERAL = /'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)"|`((?:[^`\\$]|\\.|\$(?!\{))*)`/g;
// Components translate through Plugin Kit's useTranslation() as t(…), bound to the formie category.
const T_HELPER_CALL = /(?<![\w.$])t\(\s*(?:'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)"|`((?:[^`\\$]|\\.|\$(?!\{))*)`)\s*[,)]/g;
const CRAFT_T_CALL = /Craft\.t\(\s*['"]formie['"]\s*,\s*(?:'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)"|`((?:[^`\\$]|\\.|\$(?!\{))*)`)\s*[,)]/g;
const TRANSLATION_KEY = /^\s*'((?:[^'\\]|\\.)*)'\s*=>/;

const unescape = (value) => {return value.replace(/\\(.)/gs, (match, char) => {return { n: '\n', t: '\t' }[char] ?? char})};

const readTranslationKeys = async(file) => {
    const keys = new Set();

    for (const line of (await fsPromises.readFile(file, 'utf8')).split('\n')) {
        const match = line.match(TRANSLATION_KEY);

        if (match) {
            keys.add(unescape(match[1]));
        }
    }

    return keys;
};

const listSourceFiles = async(dir) => {
    const files = [];

    for (const entry of await fsPromises.readdir(dir, { withFileTypes: true })) {
        const entryPath = path.join(dir, entry.name);

        if (entry.isDirectory()) {
            files.push(...await listSourceFiles(entryPath));
        } else if (SOURCE_EXTENSIONS.has(path.extname(entry.name))) {
            files.push(entryPath);
        }
    }

    return files;
};

export const collectCpMessages = async({ sourceDir, translationsFile, packageDirs = [] }) => {
    const keys = await readTranslationKeys(translationsFile);
    const messages = new Set();

    const collect = (text) => {
        for (const match of text.matchAll(STRING_LITERAL)) {
            const value = unescape(match[1] ?? match[2] ?? match[3] ?? '');

            if (keys.has(value)) {
                messages.add(value);
            }
        }
    };

    for (const file of await listSourceFiles(sourceDir)) {
        const source = await fsPromises.readFile(file, 'utf8');

        // Line by line, so an apostrophe in a comment or JSX text can't pair up with a quote further on.
        source.split('\n').forEach(collect);

        // Every message written straight into a call, including those missing from the English file, which a
        // project's own translations can still cover. This also finds calls that put the message on its own line.
        for (const match of [...source.matchAll(CRAFT_T_CALL), ...source.matchAll(T_HELPER_CALL)]) {
            const value = unescape(match[1] ?? match[2] ?? match[3] ?? '');

            if (value.trim() !== '') {
                messages.add(value);
            }
        }
    }

    // Plugin Kit's components translate in the formie category too, so their built files count, matched against
    // the English keys only.
    for (const dir of packageDirs) {
        for (const file of await listSourceFiles(dir)) {
            (await fsPromises.readFile(file, 'utf8')).split('\n').forEach(collect);
        }
    }

    return [...messages].sort();
};

export const writeCpMessages = async({ sourceDir, translationsFile, packageDirs = [], outputFile }) => {
    const messages = await collectCpMessages({ sourceDir, translationsFile, packageDirs });

    await fsPromises.mkdir(path.dirname(outputFile), { recursive: true });
    await fsPromises.writeFile(outputFile, `${JSON.stringify(messages, null, 4)}\n`);

    return messages;
};
