/** @jest-environment jsdom */
import { createElement } from "react";
import { renderToString } from "react-dom/server";
import {
	type SessionAccount,
	useSessionAccount,
} from "../../scripts/hooks/useSessionAccount";

let result: SessionAccount | null | undefined;

function AccountProbe(): null {
	result = useSessionAccount();
	return null;
}

function renderAccount(): SessionAccount | null | undefined {
	result = undefined;
	renderToString(createElement(AccountProbe));
	return result;
}

function setAccount(content: string): void {
	const meta = document.createElement("meta");
	meta.id = "app-account";
	meta.content = content;
	document.head.appendChild(meta);
}

afterEach(() => {
	document.getElementById("app-account")?.remove();
});

test("returns null when the account meta element is absent", () => {
	expect(renderAccount()).toBeNull();
});

test("reads the complete session account from the meta element", () => {
	const account = {
		userId: "1",
		loginId: "login",
		name: 'A & "B"',
		level: "administrator",
		state: "enabled",
	};
	setAccount(JSON.stringify(account));

	expect(renderAccount()).toEqual(account);
});

test.each([
	["malformed JSON", "{"],
	["an invalid account", '{"level":"administrator"}'],
	[
		"an unknown level",
		'{"userId":"1","loginId":"login","name":"name","level":"other","state":"enabled"}',
	],
])("rejects %s", (_description, content) => {
	setAccount(content);
	expect(renderAccount).toThrow();
});

test("rejects a non-meta account element", () => {
	const element = document.createElement("div");
	element.id = "app-account";
	document.body.appendChild(element);
	expect(renderAccount).toThrow("Invalid app-account meta element");
});
