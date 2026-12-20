import { Box, CssBaseline } from "@mui/material";
import type { ReactNode } from "react";
import type { JSX } from "react/jsx-runtime";
import { isMobile } from "../../core/responsive";
import { useClientSize } from "../../hooks/useClientSize";
import { Contents } from "../default/Contents";
import { Footer } from "../default/Footer";
import { Navigator } from "../default/Navigator";
import { Title } from "../default/Title";

export interface DefaultPageProps {
	readonly children?: ReactNode;
}

export function DefaultPage(props: DefaultPageProps): JSX.Element {
	const { children } = props;
	const clientSize = useClientSize();
	const mobile = isMobile(clientSize);

	const rawTitleElement = document.getElementsByTagName("title");
	if (rawTitleElement.length === 0) {
		throw new Error("Title element not found");
	}
	const rawTitle = rawTitleElement[0].dataset.title;

	return (
		<>
			<CssBaseline />
			<Box
				sx={{
					minHeight: "100vh",
					display: "flex",
					flexDirection: "column",
					backgroundColor: "#ddd",
					color: "#111",
				}}
			>
				<Box
					component="header"
					sx={{
						position: mobile ? "relative" : "fixed",
						top: 0,
						left: 0,
						right: 0,
						height: mobile ? "40px" : "120px",
						flex: "0 0 auto",
						zIndex: 1100,
					}}
				>
					<Title title={rawTitle} isMobile={mobile} />
					<Navigator isMobile={mobile} />
				</Box>
				<Contents isMobile={mobile}>{children}</Contents>
				<Footer isMobile={mobile} />
			</Box>
		</>
	);
}
