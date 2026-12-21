import { Box, Typography } from "@mui/material";
import type { JSX } from "react/jsx-runtime";

export interface TitleProps {
	readonly title: string | undefined;
	readonly isMobile: boolean;
	readonly isDevelopment: boolean;
}

export function Title(props: TitleProps): JSX.Element {
	const { title, isMobile, isDevelopment } = props;
	const titleText = title ?? "トップ";

	return (
		<Typography
			component="h1"
			variant="h1"
			id="page-title"
			sx={(theme) => ({
				position: isMobile ? "relative" : "absolute",
				top: 0,
				left: 0,
				width: isMobile ? "calc(100% - 40px)" : "100%",
				height: isMobile ? "40px" : "60px",
				boxSizing: "border-box",
				margin: 0,
				paddingLeft: isMobile ? 0 : "16px",
				backgroundColor: isMobile
					? theme.palette.layout.page
					: theme.palette.layout.header,
				boxShadow: isMobile
					? "none"
					: `0 0 4px 2px ${theme.palette.layout.header}`,
				fontSize: "16pt",
				fontWeight: 700,
				lineHeight: isMobile ? "40px" : "60px",
				textAlign: isMobile ? "center" : "left",
				textOverflow: "ellipsis",
				whiteSpace: "nowrap",
				overflow: "hidden",
			})}
		>
			{titleText}
			{isDevelopment && (
				<Box
					component="span"
					className="mute"
					sx={{ marginLeft: "1em", opacity: 0.7 }}
				>
					(dev)
				</Box>
			)}
		</Typography>
	);
}
