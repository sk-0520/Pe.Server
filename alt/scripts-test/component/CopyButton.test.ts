/** @jest-environment jsdom */
import { createElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import {
	CopyButton,
	type CopyButtonProps,
} from "../../scripts/component/CopyButton";

function renderButton(props: Omit<CopyButtonProps, "content">): HTMLElement {
	const container = document.createElement("div");
	container.innerHTML = renderToStaticMarkup(
		createElement(CopyButton, { content: "text", ...props }),
	);
	const button = container.querySelector("button");
	if (!button) {
		throw new Error("Missing copy button");
	}
	return button;
}

describe("CopyButton", () => {
	test("shows the copy icon by default with an accessible name", () => {
		const button = renderButton({});
		expect(button.querySelector("svg")).not.toBeNull();
		expect(button.getAttribute("aria-label")).toBe("コピー");
	});

	test.each([undefined, false])(
		"keeps the fixed icon alongside children when withoutIcon is %s",
		(withoutIcon) => {
			const button = renderButton({
				withoutIcon,
				children: "結果をコピー",
			});
			expect(button.querySelector("svg")).not.toBeNull();
			expect(button.textContent).toBe("結果をコピー");
		},
	);

	test("uses only the supplied children when withoutIcon is true", () => {
		const button = renderButton({
			withoutIcon: true,
			children: createElement("span", null, "独自の表示"),
		});
		expect(button.querySelector("svg")).toBeNull();
		expect(button.querySelector("span")?.textContent).toBe("独自の表示");
	});
});
