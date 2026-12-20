/** @jest-environment jsdom */
import { act, createElement } from "react";
import { createRoot, type Root } from "react-dom/client";
import { Navigator } from "../../scripts/component/default/Navigator";

describe("Navigator", () => {
	let container: HTMLDivElement;
	let root: Root;

	beforeAll(() => {
		Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
	});

	beforeEach(() => {
		container = document.createElement("div");
		document.body.appendChild(container);
		root = createRoot(container);
	});

	afterEach(() => {
		act(() => root.unmount());
		container.remove();
		document.getElementById("app-account")?.remove();
	});

	function setAccount(level: string): void {
		const meta = document.createElement("meta");
		meta.id = "app-account";
		meta.content = JSON.stringify({
			userId: "1",
			loginId: "login",
			name: "name",
			level,
			state: "enabled",
		});
		document.head.appendChild(meta);
	}

	function hrefs(parent: ParentNode): string[] {
		return Array.from(
			parent.querySelectorAll("nav a"),
			(link) => link.getAttribute("href") ?? "",
		);
	}

	test.each([
		[null, ["/", "/account/login", "/account/signup"]],
		["user", ["/", "/account/user", "/account/logout"]],
		["setup", ["/", "/management/setup", "/account/logout"]],
		[
			"administrator",
			["/", "/account/user", "/management", "/account/logout"],
		],
		["", ["/", "/account/user", "/account/logout"]],
	])("shows the existing desktop menu for level %s", (level, expected) => {
		if (level !== null) {
			setAccount(level);
		}
		act(() => root.render(createElement(Navigator, { isMobile: false })));
		expect(hrefs(container)).toEqual(expected);
	});

	test("shows the same account-specific links in the mobile drawer", () => {
		setAccount("administrator");
		act(() => root.render(createElement(Navigator, { isMobile: true })));
		const button = container.querySelector("button");
		expect(button).not.toBeNull();
		act(() => button?.click());
		expect(hrefs(document.body)).toEqual([
			"/",
			"/account/user",
			"/management",
			"/account/logout",
		]);
	});
});
