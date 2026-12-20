import * as responsive from "../../scripts/core/responsive";

describe("responsive", () => {
	test.each([
		[767, true, false],
		[768, false, true],
	])(
		"uses a mobile/PC breakpoint at 768px",
		(width: number, mobile: boolean, pc: boolean) => {
			const size = { width, height: 800 };

			expect(responsive.isMobile(size)).toBe(mobile);
			expect(responsive.isPc(size)).toBe(pc);
		},
	);

	test("exports matching media queries", () => {
		expect(responsive.mediaSet.phone).toBe("(max-width: 767px)");
		expect(responsive.mediaSet.computer).toBe("(min-width: 768px)");
	});
});
