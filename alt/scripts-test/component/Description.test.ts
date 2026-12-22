/** @jest-environment jsdom */
import { createElement } from "react";
import { renderToStaticMarkup } from "react-dom/server";
import {
	DescriptionDetail,
	DescriptionList,
	DescriptionTerm,
} from "../../scripts/component/Description";

test("renders a description list with its terms, details, and supplied props", () => {
	const container = document.createElement("div");
	container.innerHTML = renderToStaticMarkup(
		createElement(
			DescriptionList,
			{ id: "description", sx: { margin: 0 } },
			createElement(DescriptionTerm, { id: "term" }, "入力"),
			createElement(
				DescriptionDetail,
				{ "aria-labelledby": "term" },
				"値",
			),
		),
	);

	const list = container.querySelector("dl#description");
	expect(list?.querySelector("dt#term")?.textContent).toBe("入力");
	expect(list?.querySelector('dd[aria-labelledby="term"]')?.textContent).toBe(
		"値",
	);
});
